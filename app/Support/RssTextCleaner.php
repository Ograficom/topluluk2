<?php

namespace App\Support;

use Illuminate\Support\Str;

final class RssTextCleaner
{
    /** Anlamsız/deneme etiketleri: akışlarda gösterilmez, etiket sayfaları indekslenmez. */
    public const NOISY_TAGS = ['test', 'deneme', 'merhaba', 'tasarla', 'def'];

    public static function toPlainText(?string $value): string
    {
        if ($value === null || $value === '') return '';

        // Decode stored entities, then use the same safe inline HTML parser
        // as the article renderer. Never copy executable markup into a feed.
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $safe = EditorInlineHtml::render($decoded);
        $plain = html_entity_decode(strip_tags(str_replace('<br>', ' ', $safe)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $plain) ?? '');
    }

    public static function summarize(?string $value, int $limit = 320): string
    {
        $plain = self::toPlainText($value);
        $limit = max(1, $limit);
        if (mb_strlen($plain) <= $limit) return $plain;

        // Include one extra character so a boundary at the exact limit can be checked.
        $prefix = mb_substr($plain, 0, $limit + 1);
        preg_match_all('/[.!?…]+(?:["\x27”’»)\]]+)?(?=\s|$)/u', $prefix, $matches, PREG_OFFSET_CAPTURE);
        $sentence = '';
        foreach ($matches[0] ?? [] as [$punctuation, $offset]) {
            if (! self::isSentenceEnd($plain, $offset, $punctuation)) continue;
            $candidate = substr($prefix, 0, $offset + strlen($punctuation));
            if (mb_strlen($candidate) <= $limit && strlen($candidate) < strlen($plain)) {
                $sentence = $candidate;
            }
        }
        if ($sentence !== '') return $sentence;

        // If even the first sentence is long, end on a complete word and
        // reserve room for the ellipsis. Do not cut a word in half.
        $slice = mb_substr($plain, 0, max(0, $limit - 1));
        $next = mb_substr($plain, max(0, $limit - 1), 1);
        if ($next !== '' && ! preg_match('/^\s$/u', $next)) {
            $space = mb_strrpos($slice, ' ');
            $slice = $space === false ? '' : mb_substr($slice, 0, $space);
        }
        $slice = preg_replace('/[\s,.;:–—-]+$/u', '', $slice) ?? '';

        return $slice.'…';
    }

    /**
     * "M.Ö.", "MÖ 5-3. yüzyıl", "vb." gibi kısaltma ve sıra sayısı noktaları
     * cümle sonu sayılmaz; aksi halde özet yarım ifadeyle biter.
     */
    private static function isSentenceEnd(string $plain, int $offset, string $punctuation): bool
    {
        if ($punctuation !== '.') return true;
        if (! preg_match('/(\S+)$/u', substr($plain, 0, $offset), $word)) return true;
        $token = Str::lower(trim($word[1], '("\'“‘«['));
        $abbreviations = ['m.ö', 'mö', 'm.s', 'ms', 'i.ö', 'i.s', 'vb', 'vs', 'yy', 'bkz', 'örn', 'dr', 'prof', 'doç', 'yrd', 'st', 'sf', 'çev', 'haz', 'akt'];
        if (in_array($token, $abbreviations, true)) return false;

        $after = ltrim(substr($plain, $offset + strlen($punctuation)));
        if ($after === '') return true;
        $ordinal = preg_match('/^(?:\d{1,2}(?:[-–]\d{1,2})?|[ivxlcdm]+)$/u', $token) === 1;
        $initial = mb_strlen($token) === 1 && preg_match('/^\p{L}$/u', $token) === 1;
        $number = preg_match('/^\d+(?:[-–]\d+)?$/u', $token) === 1;
        // "5-3. yüzyıl", "1453. yılda": ardından küçük harf/rakam geliyorsa cümle sürüyor.
        if (($ordinal || $initial || $number) && preg_match('/^[\p{Ll}\d]/u', $after)) return false;
        // "II. Mehmet", "5. Murad", baş harf "A. Yesevi": sıra sayısı/baş harf + büyük harf.
        if ($ordinal || $initial) return false;

        return true;
    }

    /** RSS descriptions are HTML-capable: escape markup, not quotation marks. */
    public static function descriptionHtml(string $plain): string
    {
        return htmlspecialchars($plain, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Keep actual channel names; remove only the explicitly listed noisy tags. */
    public static function categories(?string $channel, array $tags): array
    {
        $blocked = self::NOISY_TAGS;
        $clean = [];
        foreach ([$channel, ...$tags] as $index => $item) {
            if (! is_string($item)) continue;
            $label = trim(self::toPlainText($item));
            $label = trim(preg_replace('/[.\s]+$/u', '', $label) ?? '');
            $label = ltrim($label, '#');
            $key = Str::lower($label);
            if ($label === '' || ($index !== 0 && (mb_strlen($label) < 2 || in_array($key, $blocked, true)))) continue;
            $clean[$key] ??= $label;
        }

        return array_values($clean);
    }
}
