<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Yeni tasarımın sayfalarının, sağ sütundan başka yerde de gösterdiği veriler (Keşfet). Sorgular AppServiceProvider'daki
 * layouts.app bileşeninin aynısı; sayfa düzenden önce çizildiği için burada da hesaplanır, istek başına bir kez.
 */
final class RedesignData
{
    /** @return Collection<string, int> etiket => yazı sayısı */
    public static function popularTags(int $limit = 8): Collection
    {
        return self::remember('r6.tags.'.$limit, fn () => Post::query()
            ->published()
            ->latest('published_at')
            ->limit(200)
            ->pluck('tags')
            ->flatMap(fn ($tags) => $tags ?? [])
            ->filter(fn ($tag) => is_string($tag) && trim($tag) !== '')
            ->countBy()
            ->sortDesc()
            ->take($limit));
    }

    /** @return Collection<int, User> */
    public static function popularAuthors(int $limit = 5): Collection
    {
        return self::remember('r6.authors.'.$limit, fn () => User::query()
            ->whereNotNull('username')
            ->where('username', '<>', '')
            ->withCount('posts')
            ->orderByDesc('posts_count')
            ->limit($limit)
            ->get());
    }

    /**
     * Sol menünün kanalları: etkin olanların hepsi, ada göre (en çok $limit). İlk yedisi görünür, kalanı "Tümünü göster"
     * ile açılır. layouts.app bileşenindeki navigationChannels 8 ile sınırlı olduğu için ayrı sorgu.
     *
     * @return Collection<int, Channel>
     */
    public static function navigationChannels(int $limit = 100): Collection
    {
        return self::remember('r6.channels.'.$limit, fn () => Channel::query()->active()->orderBy('name')->limit($limit)->get());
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
