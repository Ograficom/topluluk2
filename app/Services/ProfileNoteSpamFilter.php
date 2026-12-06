<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Str;

class ProfileNoteSpamFilter
{
    public function shouldFlag(string $body): bool
    {
        $settings = SiteSetting::current();
        $words = array_merge(
            $settings?->comment_spam_enabled ? (array) $settings->comment_spam_words : [],
            $settings?->post_spam_enabled ? (array) $settings->post_spam_words : [],
        );
        $content = $this->normalize($body);
        foreach ($words as $word) {
            if (! is_string($word)) continue;
            $needle = $this->normalize($word);
            if ($needle !== '' && preg_match('/(?:^| )'.preg_quote($needle, '/').'(?:$| )/u', $content) === 1) {
                return true;
            }
        }
        return false;
    }

    private function normalize(string $value): string
    {
        $value = Str::lower($value);
        $value = strtr($value, ['ı' => 'i', 'İ' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c']);
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '');
    }
}
