<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sunucuda üretilen konu bağlantıları (SEO iç bağlantıları): ana sayfadaki konu kümeleri ve
 * kanal sayfasındaki alt konular. Yalnız gerçekten var olan, yayında herkese açık yazısı olan
 * kanal/etiketler döner; uydurma adres üretilmez.
 */
final class TopicLinks
{
    /** Ana sayfa: en çok yazısı olan dizine açık kanallar. @return Collection<int, array{name:string,url:string,count:int}> */
    public static function homeChannels(int $limit = 8): Collection
    {
        return collect(Cache::remember('seo.topic-links.home.'.$limit, now()->addMinutes(10), function () use ($limit): array {
            return Channel::query()->active()
                ->where(fn ($query) => $query->whereNull('robots_index')->orWhere('robots_index', true))
                ->whereNotNull('slug')
                ->whereHas('posts', fn (Builder $query) => self::publicPosts($query))
                ->withCount(['posts as public_posts_count' => fn (Builder $query) => self::publicPosts($query)])
                ->orderByDesc('public_posts_count')->orderBy('name')
                ->limit($limit)->get()
                ->map(fn (Channel $channel) => [
                    'name' => $channel->name,
                    'url' => route('channels.show', $channel),
                    'count' => (int) $channel->public_posts_count,
                ])->all();
        }));
    }

    /**
     * Kanal sayfası: config/seo.php'de tanımlı alt konular (var olanlar) + kanalda en çok kullanılan etiketler.
     * @return Collection<int, array{name:string,url:string,count:int}>
     */
    public static function channelTopics(Channel $channel, int $limit = 10): Collection
    {
        return collect(Cache::remember('seo.topic-links.channel.'.$channel->id.'.'.$limit, now()->addMinutes(10), function () use ($channel, $limit): array {
            $counts = fn (Builder $query) => $query->withCount(['posts as public_posts_count' => fn (Builder $posts) => self::publicPosts($posts)->where('posts.channel_id', $channel->id)]);

            $configured = collect(config('seo.channel_topics.'.$channel->slug, []))
                ->map(fn (string $name) => Str::slug($name))->filter()->values();
            $pinned = $configured->isEmpty() ? collect() : $counts(Tag::query()->whereIn('slug', $configured->all()))->get()
                ->filter(fn (Tag $tag) => $tag->public_posts_count > 0)
                ->sortBy(fn (Tag $tag) => $configured->search($tag->slug))->values();

            $popular = $counts(Tag::query()->whereNotIn('id', $pinned->pluck('id'))
                ->whereHas('posts', fn (Builder $posts) => self::publicPosts($posts)->where('posts.channel_id', $channel->id)))
                ->orderByDesc('public_posts_count')->orderBy('name')
                ->limit(max(0, $limit - $pinned->count()))->get();

            return $pinned->concat($popular)->take($limit)->map(fn (Tag $tag) => [
                'name' => $tag->name,
                'url' => route('tags.show', ['tag' => $tag->slug]),
                'count' => (int) $tag->public_posts_count,
            ])->values()->all();
        }));
    }

    /** Herkese açık, yayında, dizine uygun yazılar. */
    public static function publicPosts(Builder $query): Builder
    {
        return $query->where('posts.is_published', true)->where('posts.is_spam', false)->where('posts.is_draft', false)
            ->where(fn (Builder $time) => $time->whereNull('posts.published_at')->orWhere('posts.published_at', '<=', now()))
            ->where('posts.audience', 'public')->whereNull('posts.advertisement_id')->where('posts.is_adult', false);
    }

    /** Etiket sayfasının dizine alınacak kadar içeriği var mı? */
    public static function tagIsIndexable(Tag $tag): bool
    {
        if (in_array(Str::lower(trim((string) $tag->name)), RssTextCleaner::NOISY_TAGS, true)
            || in_array(Str::lower(trim((string) $tag->slug)), RssTextCleaner::NOISY_TAGS, true)) {
            return false;
        }

        return self::publicPosts($tag->posts()->getQuery())->count() >= (int) config('seo.tag_min_posts', 2);
    }
}
