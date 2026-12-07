<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Str;

class ProfileNoteSpamFilter
{
    public function shouldFlag(string $body): bool
    {
        foreach ($this->segments($body) as $segment) {
            if ($segment['masked']) return true;
        }
        return false;
    }

    public function segments(string $body, ?array $words = null): array
    {
        if ($words === null) {
            $settings = SiteSetting::current();
            $words = array_merge(
                $settings?->comment_spam_enabled ? (array) $settings->comment_spam_words : [],
                $settings?->post_spam_enabled ? (array) $settings->post_spam_words : [],
            );
        }
        preg_match_all('/[\p{L}\p{N}]+/u', $body, $matches, PREG_OFFSET_CAPTURE);
        $tokens = $matches[0] ?? [];
        $normalized = array_map(fn ($token) => $this->normalize($token[0]), $tokens);
        $ranges = [];
        foreach ($words as $word) {
            if (!is_string($word)) continue;
            $needle = $this->normalize($word);
            if ($needle === '') continue;
            $parts = explode(' ', $needle);
            $length = count($parts);
            for ($i = 0; $i + $length <= count($tokens); $i++) {
                if (array_slice($normalized, $i, $length) !== $parts) continue;
                $last = $tokens[$i + $length - 1];
                $ranges[] = [$tokens[$i][1], $last[1] + strlen($last[0])];
            }
        }
        usort($ranges, fn ($a, $b) => $a[0] <=> $b[0]);
        $merged = [];
        foreach ($ranges as [$start, $end]) {
            $last = count($merged) - 1;
            if ($last >= 0 && $start <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $end);
            } else {
                $merged[] = [$start, $end];
            }
        }
        $result = [];
        $cursor = 0;
        foreach ($merged as [$start, $end]) {
            if ($start > $cursor) $result[] = ['masked' => false, 'text' => substr($body, $cursor, $start - $cursor)];
            $result[] = ['masked' => true, 'length' => max(1, mb_strlen(substr($body, $start, $end - $start)))];
            $cursor = $end;
        }
        if ($cursor < strlen($body)) $result[] = ['masked' => false, 'text' => substr($body, $cursor)];
        return $result;
    }

    private function normalize(string $value): string
    {
        $value = Str::lower(strtr($value, ['İ' => 'i', 'I' => 'i']));
        $value = strtr($value, ['ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c']);
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '');
    }
}
