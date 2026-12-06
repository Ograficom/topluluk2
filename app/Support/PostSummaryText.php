<?php

namespace App\Support;

final class PostSummaryText
{
    public const MIN_WORDS = 200;

    public static function plain(string $raw): string
    {
        $decoded = json_decode($raw, true);
        $parts = [];
        if (is_array($decoded['blocks'] ?? null)) {
            foreach ($decoded['blocks'] as $block) {
                if (! in_array($block['type'] ?? '', ['paragraph', 'header', 'quote', 'list', 'table', 'checklist'], true)) continue;
                $walk = function ($value) use (&$walk, &$parts) {
                    if (is_string($value)) $parts[] = $value;
                    elseif (is_array($value)) foreach ($value as $key => $item) {
                        if (is_int($key) || in_array($key, ['text', 'content', 'items'], true)) $walk($item);
                    }
                };
                $walk($block['data'] ?? []);
            }
        } else {
            $parts[] = $raw;
        }
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(implode("\n", $parts)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    public static function isLong(string $text): bool
    {
        return preg_match_all('/[\p{L}\p{N}]+(?:[’\x{0027}-][\p{L}\p{N}]+)*/u', $text) >= self::MIN_WORDS;
    }
}
