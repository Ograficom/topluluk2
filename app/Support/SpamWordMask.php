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
            $attributes->set($key, $scope === 'note' ? array_merge(
                $settings?->comment_spam_enabled ? (array) $settings->comment_spam_words : [],
                $settings?->post_spam_enabled ? (array) $settings->post_spam_words : [],
            ) : ($enabled ? (array) $words : []));
        }

        return $attributes->get($key);
    }

    private static function mask(int $length): string
    {
        // Reference Canvas: speed 1, density 70%, radius 1.34–3.03.
        // The SVG is a static fallback only; the common script animates its dots.
        $width = min(396, max(40, $length * 22));
        $height = 44;
        $count = max(30, min(371, (int) round($width * $height / 23 * .7)));
        $paths = '';
        for ($i = 0; $i < $count; $i++) {
            $bytes = unpack('C*', hash('sha256', $width.':'.$i, true));
            $x = 6 + ($width - 12) * $bytes[1] / 255;
            $y = 6 + ($height - 12) * $bytes[2] / 255;
            $r = 1.34 + 1.69 * $bytes[3] / 255;
            $paths .= sprintf('<circle cx="%.2F" cy="%.2F" r="%.2F" opacity="%.2F"/>', $x, $y, $r, .65 + .35 * $bytes[4] / 255);
        }

        $em = min(9, max(1.3, $length * .5));
        return '<span class="note-spam-mask content-spam-mask" data-spam-particles data-speed="1" data-density="70" role="img" aria-label="Sansürlü kelime" style="display:inline-block;width:'.$em.'em;height:1em;max-width:100%;vertical-align:-.12em;line-height:0;overflow:hidden">'
            .'<svg aria-hidden="true" focusable="false" viewBox="0 0 '.$width.' '.$height.'" preserveAspectRatio="none" style="display:block;width:100%;height:100%;fill:currentColor;stroke:none" xmlns="http://www.w3.org/2000/svg">'.$paths.'</svg></span>';
    }
}
