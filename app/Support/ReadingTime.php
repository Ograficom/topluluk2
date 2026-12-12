<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Facades\Cache;

/**
 * Yazının tahmini okuma süresi (dakika). Türkçe metin için dakikada ~200 kelime, metin içindeki
 * her görsel için ~10 sn eklenir. Kısa paylaşımlarda (1 dakikanın altı) gösterilmez.
 */
final class ReadingTime
{
    public const WORDS_PER_MINUTE = 200;
    public const MIN_WORDS = 150;

    public static function minutes(Post $post): ?int
    {
        $body = (string) $post->body;
        if ($body === '') return null;

        $key = 'post.reading-time.'.$post->id.'.'.md5($body);

        return Cache::remember($key, now()->addWeek(), static function () use ($body): int {
            return self::fromBody($body) ?? 0;
        }) ?: null;
    }

    public static function fromBody(string $body): ?int
    {
        $words = preg_match_all('/[\p{L}\p{N}]+(?:[’\x{0027}-][\p{L}\p{N}]+)*/u', PostSummaryText::plain($body));
        if ($words < self::MIN_WORDS) return null;

        $images = 0;
        $decoded = json_decode($body, true);
        foreach ((array) ($decoded['blocks'] ?? []) as $block) {
            $type = is_array($block) ? ($block['type'] ?? '') : '';
            if ($type === 'image') $images++;
            elseif ($type === 'gallery' || $type === 'imageGallery') $images += max(1, count((array) data_get($block, 'data.items', data_get($block, 'data.images', []))));
        }

        return max(1, (int) ceil(($words / self::WORDS_PER_MINUTE) + ($images * 10 / 60)));
    }

    public static function label(Post $post): ?string
    {
        $minutes = self::minutes($post);

        return $minutes ? $minutes.' dk okuma' : null;
    }
}
