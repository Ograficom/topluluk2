<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Akış filtreleri (Ayarlar > Akış): kullanıcının gizlediği kanallar ve başlığında ya da özetinde geçmesini istemediği
 * kelimeler ana sayfanın Popüler ve Yeni akışlarında görünmez. Kanal sayfasına ya da yazıya doğrudan gidilince görünür.
 */
final class FeedFilters
{
    public const MAX_WORDS = 50;

    public const MAX_WORD_LENGTH = 40;

    public static function apply(Builder $query, ?User $viewer): Builder
    {
        if (! $viewer) {
            return $query;
        }

        $channels = array_values(array_filter(array_map('intval', (array) ($viewer->muted_channels ?? []))));
        $words = self::words($viewer);

        $hidden = array_map('intval', (array) data_get($viewer->notification_preferences, 'hidden_posts', []));
        return $query
            ->when($hidden !== [], fn (Builder $q) => $q->whereNotIn('posts.id', $hidden))
            ->when($channels !== [], fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('channel_id')->orWhereNotIn('channel_id', $channels)))
            ->when($words !== [], function (Builder $q) use ($words): void {
                foreach ($words as $word) {
                    $like = '%'.$word.'%';
                    $q->where('title', 'not like', $like)
                        ->where(fn (Builder $w) => $w->whereNull('excerpt')->orWhere('excerpt', 'not like', $like));
                }
            });
    }

    /** Yan sütun gibi akış dışı listeler için: bu yazı bu okurun filtrelerine takılıyor mu. */
    public static function hides(Post $post, ?User $viewer): bool
    {
        if (! $viewer) {
            return false;
        }

        if (in_array((int) $post->id, array_map('intval', (array) data_get($viewer->notification_preferences, 'hidden_posts', [])), true)) return true;

        if ($post->channel_id && in_array((int) $post->channel_id, array_map('intval', (array) ($viewer->muted_channels ?? [])), true)) {
            return true;
        }

        $text = mb_strtolower($post->title.' '.$post->excerpt);
        foreach (self::words($viewer) as $word) {
            if (str_contains($text, mb_strtolower($word))) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public static function words(User $user): array
    {
        return self::clean((array) ($user->muted_words ?? []));
    }

    /**
     * Virgülle ya da satır satır yazılmış kelimeler. % ve _ veritabanında joker olduğu için çıkarılır.
     *
     * @return list<string>
     */
    public static function parseWords(?string $text): array
    {
        return self::clean(preg_split('/[,\n\r]+/u', (string) $text) ?: []);
    }

    /** @return list<string> */
    private static function clean(array $words): array
    {
        $clean = [];
        foreach ($words as $word) {
            $word = trim(str_replace(['%', '_'], '', (string) $word));
            if ($word === '' || mb_strlen($word) > self::MAX_WORD_LENGTH) {
                continue;
            }
            $clean[mb_strtolower($word)] ??= $word;
        }

        return array_slice(array_values($clean), 0, self::MAX_WORDS);
    }
}
