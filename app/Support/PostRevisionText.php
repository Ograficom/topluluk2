<?php

namespace App\Support;

/** Düzenleme geçmişi karşılaştırması için yazının paragraf paragraf düz metni. */
final class PostRevisionText
{
    public const MAX = 60000;

    public static function fromBody(?string $raw): string
    {
        $raw = (string) $raw;
        $decoded = json_decode($raw, true);
        $lines = [];
        if (is_array($decoded['blocks'] ?? null)) {
            foreach ($decoded['blocks'] as $block) {
                if (! is_array($block)) continue;
                $parts = [];
                $walk = function ($value) use (&$walk, &$parts): void {
                    if (is_string($value)) $parts[] = $value;
                    elseif (is_array($value)) foreach ($value as $key => $item) {
                        if (is_int($key) || in_array($key, ['text', 'content', 'items', 'caption'], true)) $walk($item);
                    }
                };
                $walk($block['data'] ?? []);
                $line = self::clean(implode(' ', $parts));
                if ($line !== '') $lines[] = $line;
            }
        } elseif ($raw !== '') {
            foreach (preg_split('/\R+/u', strip_tags(str_ireplace(['<br>', '<br/>', '<br />', '</p>'], "\n", $raw))) ?: [] as $line) {
                $line = self::clean($line);
                if ($line !== '') $lines[] = $line;
            }
        }

        return mb_substr(implode("\n", $lines), 0, self::MAX);
    }

    private static function clean(string $text): string
    {
        return trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }
}
