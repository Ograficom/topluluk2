<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * "Bunu mu demek istediniz?": sonuç çıkmayan aramada her kelime etiket, kanal ve son yazı başlıklarındaki
 * kelimelerle karşılaştırılır (Türkçe harfler sadeleştirilerek, Levenshtein mesafesi). Aday sözlük 1 saat önbellekte.
 */
final class SearchSuggestion
{
    public static function for(string $term): ?string
    {
        $words = preg_split('/\s+/u', trim($term)) ?: [];
        if ($words === [] || count($words) > 6) return null;
        $dictionary = self::dictionary();
        if ($dictionary === []) return null;

        $changed = false;
        $result = [];
        foreach ($words as $word) {
            $folded = self::fold($word);
            $length = mb_strlen($folded);
            if ($length < 3) { $result[] = $word; continue; }
            if (isset($dictionary[$folded])) {
                // Türkçe harfsiz yazılmışsa (mutfagi → mutfağı) doğru yazımı öner.
                $lower = mb_strtolower(strtr($word, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
                if ($dictionary[$folded] !== $lower) $changed = true;
                $result[] = $dictionary[$folded] !== $lower ? $dictionary[$folded] : $word;
                continue;
            }
            $limit = $length <= 4 ? 1 : ($length <= 8 ? 2 : 3);
            $best = null;
            $bestDistance = PHP_INT_MAX;
            foreach ($dictionary as $candidate => $original) {
                if (abs(strlen($candidate) - strlen($folded)) > $limit) continue;
                $distance = levenshtein($folded, $candidate);
                if ($distance < $bestDistance || ($distance === $bestDistance && $best !== null && mb_strlen($original) < mb_strlen($best))) {
                    $bestDistance = $distance;
                    $best = $original;
                }
            }
            if ($best !== null && $bestDistance <= $limit) {
                $result[] = $best;
                $changed = true;
            } else {
                $result[] = $word;
            }
        }

        $suggestion = implode(' ', $result);
        return $changed && self::fold($suggestion) !== self::fold($term) ? $suggestion : null;
    }

    public static function fold(string $text): string
    {
        $text = mb_strtolower(strtr($text, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
        return strtr($text, ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
    }

    /** @return array<string, string> sadeleştirilmiş => özgün kelime */
    private static function dictionary(): array
    {
        try {
            return Cache::remember('search-suggestion-dictionary:v1', now()->addHour(), function (): array {
                $texts = DB::table('tags')->orderByDesc('id')->limit(3000)->pluck('name')
                    ->merge(DB::table('channels')->limit(500)->pluck('name'))
                    ->merge(DB::table('posts')->where('is_published', true)->where('is_spam', false)
                        ->orderByDesc('id')->limit(1500)->pluck('title'));
                $words = [];
                foreach ($texts as $text) {
                    foreach (preg_split('/[^\p{L}\p{N}]+/u', (string) $text) ?: [] as $word) {
                        if (mb_strlen($word) < 3 || mb_strlen($word) > 30 || preg_match('/^\d+$/', $word)) continue;
                        $lower = mb_strtolower(strtr($word, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
                        $words[self::fold($lower)] ??= $lower;
                        if (count($words) >= 20000) break 2;
                    }
                }
                return $words;
            });
        } catch (\Throwable) {
            return [];
        }
    }
}
