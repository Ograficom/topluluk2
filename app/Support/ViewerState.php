<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Yeni tasarımın kartları için okuyucunun durumu ve sayılar, istek başına bir kez sorgulanır
 * (bir sayfadaki her kart için ayrı sorgu olmasın diye). Değerler isteğin kendisinde saklanır.
 */
final class ViewerState
{
    /** @return list<int> */
    public static function channelIds(): array
    {
        return self::remember('r6.channels', fn () => auth()->user()?->channels()->pluck('channels.id')->map(fn ($id) => (int) $id)->all() ?? []);
    }

    /** @return list<int> */
    public static function followingIds(): array
    {
        return self::remember('r6.following', fn () => auth()->user()?->following()->pluck('users.id')->map(fn ($id) => (int) $id)->all() ?? []);
    }

    /** @return list<int> */
    public static function bookmarkIds(): array
    {
        return self::remember('r6.bookmarks', fn () => auth()->user()?->bookmarks()->pluck('posts.id')->map(fn ($id) => (int) $id)->all() ?? []);
    }

    /** @return list<int> */
    public static function repostIds(): array
    {
        return self::remember('r6.reposts', fn () => auth()->check()
            ? DB::table('post_reposts')->where('user_id', auth()->id())->pluck('post_id')->map(fn ($id) => (int) $id)->all()
            : []);
    }

    /** Üyenin favori klasörü var mı? Varsa yer imi simgesi klasör menüsünü açar. */
    public static function hasBookmarkFolders(): bool
    {
        return self::remember('r6.bookmark-folders', fn () => (bool) auth()->user()?->bookmarkFolders()->exists());
    }

    /**
     * Yazıların kayıt (favori) ve repost sayıları: ['bookmarks' => [id => n], 'reposts' => [id => n]].
     * Bir sayfa önce prime() ile hepsini bir kerede yükler; yüklenmemiş yazı için tek tek sorgulanır.
     *
     * @param  iterable<int>  $postIds
     */
    public static function prime(iterable $postIds): void
    {
        $ids = collect($postIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) {
            return;
        }

        $known = request()->attributes->get('r6.counts', ['bookmarks' => [], 'reposts' => [], 'reactions' => []]);
        $missing = $ids->reject(fn ($id) => array_key_exists($id, $known['bookmarks']))->values();
        if ($missing->isEmpty()) {
            return;
        }

        $bookmarks = DB::table('post_bookmarks')->whereIn('post_id', $missing)->groupBy('post_id')->selectRaw('post_id, count(*) as aggregate')->pluck('aggregate', 'post_id');
        $reposts = DB::table('post_reposts')->whereIn('post_id', $missing)->groupBy('post_id')->selectRaw('post_id, count(*) as aggregate')->pluck('aggregate', 'post_id');
        $reactions = Reactions::forPosts($missing);

        foreach ($missing as $id) {
            $known['bookmarks'][$id] = (int) ($bookmarks[$id] ?? 0);
            $known['reposts'][$id] = (int) ($reposts[$id] ?? 0);
            $known['reactions'][$id] = $reactions[$id] ?? [];
        }

        request()->attributes->set('r6.counts', $known);
    }

    public static function bookmarkCount(int $postId): int
    {
        self::prime([$postId]);

        return request()->attributes->get('r6.counts')['bookmarks'][$postId] ?? 0;
    }

    public static function repostCount(int $postId): int
    {
        self::prime([$postId]);

        return request()->attributes->get('r6.counts')['reposts'][$postId] ?? 0;
    }

    /** @return list<array{emoji: string, count: int}> */
    public static function reactions(int $postId): array
    {
        self::prime([$postId]);

        return request()->attributes->get('r6.counts')['reactions'][$postId] ?? [];
    }

    private static function remember(string $key, callable $resolve): mixed
    {
        $request = request();

        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, $resolve());
        }

        return $request->attributes->get($key);
    }
}
