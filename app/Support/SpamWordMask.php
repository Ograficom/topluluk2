<?php

namespace App\Support;

use App\Models\SiteSetting;
use App\Services\ProfileNoteSpamFilter;

final class SpamWordMask
{
    public static function render(?string $text, string $scope = 'post', ?callable $plainRenderer = null): string
    {
        $text = (string) $text;
        $plainRenderer ??= static fn (string $value): string => e($value);
        $words = self::words($scope);
        if ($words === [] || $text === '') return $plainRenderer($text);

        $segments = app(ProfileNoteSpamFilter::class)->segments($text, $words);
        return implode('', array_map(
            static fn (array $part): string => $part['masked']
                ? self::mask((int) $part['length'])
                : $plainRenderer($part['text']),
            $segments
        ));
    }

    public static function editor(mixed $value): string
    {
        return EditorInlineHtml::render($value, static fn (string $text): string => self::render($text));
    }

    public static function comment(?string $text, bool $mentions = false): string
    {
        $plain = $mentions ? static fn (string $value): string =>
            preg_replace_callback('/(?<![\p{L}\p{N}_.@])@[\p{L}\p{N}_][\p{L}\p{N}_.-]*/u',
                static fn ($match) => '<span class="r6-comment-mention">'.e($match[0]).'</span>', e($value)) ?? e($value)
            : null;

        return nl2br(self::render($text, 'comment', $plain));
    }

    private static function words(string $scope): array
    {
        $key = self::class.':'.$scope;
        $attributes = request()->attributes;
        if (!$attributes->has($key)) {
            $settings = SiteSetting::current();
            $enabled = $scope === 'comment' ? $settings?->comment_spam_enabled : $settings?->post_spam_enabled;
            $words = $scope === 'comment' ? $settings?->comment_spam_words : $settings?->post_spam_words;
            $attributes->set($key, $enabled ? (array) $words : []);
        }

        return $attributes->get($key);
    }

    private static function mask(int $length): string
    {
        // Same particle density and dot radius as the profile-note canvas.
        // Self-contained SVG also works in AJAX-loaded cards without animation loops.
        $width = min(240, max(36, $length * 14));
        $count = max(30, min(366, (int) round($width * 30 / 11)));
        $paths = '';
        for ($i = 0; $i < $count; $i++) {
            $bytes = unpack('C*', hash('sha256', $width.':'.$i, true));
            $x = 3 + ($width - 6) * $bytes[1] / 255;
            $y = 3 + 24 * $bytes[2] / 255;
            $r = .7 + .83 * $bytes[3] / 255;
            $paths .= sprintf('<circle cx="%.2F" cy="%.2F" r="%.2F" opacity="%.2F"/>', $x, $y, $r, .65 + .35 * $bytes[4] / 255);
        }

        $em = min(9, max(1.3, $length * .5));
        return '<span class="note-spam-mask content-spam-mask" role="img" aria-label="Sansürlü kelime" style="display:inline-block;width:'.$em.'em;height:1em;max-width:100%;vertical-align:-.12em;line-height:0;overflow:hidden">'
            .'<svg aria-hidden="true" focusable="false" viewBox="0 0 '.$width.' 30" preserveAspectRatio="none" style="display:block;width:100%;height:100%;fill:currentColor;stroke:none" xmlns="http://www.w3.org/2000/svg">'.$paths.'</svg></span>';
    }
}
