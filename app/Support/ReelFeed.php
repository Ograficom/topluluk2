<?php

namespace App\Support;

use App\Models\Post;
use App\Models\PostReaction;
use App\Models\Reel;
use App\Models\ReelLike;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Reels akışı: sitede paylaşılan videolu yazılar ile sosyal medyadan gelen reels, yeniden eskiye. */
final class ReelFeed
{
    public const PER_PAGE = 8;
    /** Profili ayrıca seçilmemiş kanallardan gelen reels'i sitede paylaşan resmî hesap. */
    public const DEFAULT_USERNAME = 'ografi';

    /** @return array{items:Collection,more:bool} */
    public static function page(?User $viewer, int $page): array
    {
        // İki kaynaktan da sayfa sonuna kadar alınıp birleştirilir; sıralama sayfalar arasında bozulmaz.
        $limit = $page * self::PER_PAGE + 1;
        $rows = self::posts($viewer)->latest('published_at')->latest('id')->limit($limit)->get(['id', 'published_at'])
            ->map(fn (Post $post) => ['post', $post->id, $post->published_at->getTimestamp()])->toBase();
        if (SchemaFeatures::has('reels', 'id')) {
            $rows = $rows->concat(Reel::query()->where('is_active', true)->latest('published_at')->latest('id')->limit($limit)->get(['id', 'published_at'])
                ->map(fn (Reel $reel) => ['reel', $reel->id, $reel->published_at?->getTimestamp() ?? 0])->toBase());
        }
        $rows = $rows->sortByDesc(fn (array $row) => $row[2])->values();

        return [
            'items' => self::load($viewer, $rows->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)),
            'more' => $rows->count() > $page * self::PER_PAGE,
        ];
    }

    /** Sayfanın stil ve betik sürümü; açık kalmış eski sekme bunu görünce kendini yeniler. */
    public static function version(): string
    {
        return @filemtime(public_path('assets/redesign/reels.css')).'-'.@filemtime(public_path('assets/redesign/reels.js'));
    }

    /** Paylaşılan tek reels ("post-12", "reel-7"). */
    public static function find(?User $viewer, string $key): ?array
    {
        if (! preg_match('/\A(post|reel)-(\d{1,18})\z/', $key, $match)) return null;

        return self::load($viewer, collect([[$match[1], (int) $match[2]]]))->first();
    }

    private static function load(?User $viewer, Collection $rows): Collection
    {
        $ids = fn (string $type) => $rows->filter(fn ($row) => $row[0] === $type)->pluck(1);
        $posts = $ids('post')->isEmpty() ? collect() : self::posts($viewer)->with(['user', 'channel'])->withCount('comments')->whereKey($ids('post'))->get()->keyBy('id');
        $reels = $ids('reel')->isEmpty() || ! SchemaFeatures::has('reels', 'id') ? collect()
            : Reel::query()->with(['user', 'source.user'])
                ->when(self::interactive(), fn (Builder $query) => $query->withCount(['comments' => fn (Builder $q) => $q->whereHas('user')]))
                ->where('is_active', true)->whereKey($ids('reel'))->get()->keyBy('id');

        $sounds = ReelSound::forPosts($posts);
        // Tepkiler: özet (çoktan aza) ve ziyaretçinin kendi tepkisi
        $postReactions = Reactions::forPosts($posts->keys());
        $reelReactions = self::interactive() ? Reactions::forReels($reels->keys()) : [];
        $minePosts = $viewer && $posts->isNotEmpty() ? PostReaction::query()->where('user_id', $viewer->id)->whereIn('post_id', $posts->keys())->get()->keyBy('post_id') : collect();
        $mineReels = $viewer && $reels->isNotEmpty() && self::interactive() ? ReelLike::query()->where('user_id', $viewer->id)->whereIn('reel_id', $reels->keys())->get()->keyBy('reel_id') : collect();

        $savedPosts = $viewer && $posts->isNotEmpty() ? $viewer->bookmarks()->whereIn('posts.id', $posts->keys())->pluck('posts.id')->flip() : collect();
        $savedReels = $viewer && $reels->isNotEmpty() && self::savable() ? DB::table('reel_bookmarks')->where('user_id', $viewer->id)->whereIn('reel_id', $reels->keys())->pluck('reel_id')->flip() : collect();

        return $rows->map(function (array $row) use ($posts, $reels, $viewer, $sounds, $postReactions, $reelReactions, $minePosts, $mineReels, $savedPosts, $savedReels): ?array {
            if ($row[0] === 'post') return ($post = $posts->get($row[1])) && ($item = self::fromPost($post, $viewer)) ? $item + ['save_url' => route('posts.bookmarks.toggle', $post), 'folder_url' => route('posts.bookmarks.folder', $post), 'folder_choices' => route('favorites.folders.choices', ['post' => $post->id]), 'saved' => $savedPosts->has($post->id), 'sound' => $sounds->get($post->id), 'reactions' => $postReactions[$post->id] ?? [], 'mine' => ($mine = $minePosts->get($post->id)) ? Reactions::display($mine->emoji, $mine->type) : ''] : null;

            return ($reel = $reels->get($row[1])) ? self::fromReel($reel) + ['save_url' => self::savable() ? route('reels.save', $reel) : null, 'folder_url' => self::folderable() ? route('reels.save.folder', $reel) : null, 'folder_choices' => route('favorites.folders.choices', ['reel' => $reel->id]), 'saved' => $savedReels->has($reel->id), 'reactions' => $reelReactions[$reel->id] ?? [], 'mine' => ($mine = $mineReels->get($reel->id)) ? Reactions::display($mine->emoji) : ''] : null;
        })->filter()->values();
    }

    private static function posts(?User $viewer): Builder
    {
        return Post::query()->published()->whereNotNull('posts.published_at')->whereNull('posts.advertisement_id')
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $q) => $q->whereNotNull('posts.video_path')->where('posts.video_path', '<>', ''))
                ->orWhere(fn (Builder $q) => $q->whereNotNull('posts.video_url')->where('posts.video_url', '<>', ''))
                ->orWhere('posts.body', 'like', '%"type":"embed"%'))
            ->when(! $viewer?->show_adult_content, fn (Builder $query) => $query->where('posts.is_adult', false))
            ->when($viewer, fn (Builder $query) => $query->whereNotIn('posts.user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('posts.user_id', $viewer->blockedByUsers()->select('users.id')));
    }

    private static function fromPost(Post $post, ?User $viewer): ?array
    {
        if ($post->proLockedFor($viewer)) return null;
        $player = self::postPlayer($post);
        if ($player === null) return null;
        $poster = $post->coverImageUrl();
        if ($poster && ! $viewer?->show_adult_content && in_array($poster, $post->adultImageUrls(), true)) $poster = null;

        return $player + [
            'key' => 'post-'.$post->id,
            'title' => $post->title,
            'author' => $post->user?->displayName(),
            'author_url' => $post->user ? route('profiles.show', $post->user) : null,
            'user' => $post->user,
            'poster' => $poster ?? $player['thumbnail'] ?? null,
            'url' => route('posts.show', $post),
            'internal' => true,
            'comments' => $post->comments_count,
            'like_url' => route('posts.reactions.store', ['post' => $post, 'type' => 'like']),
            'place' => $post->channel?->name,
        ];
    }

    private static function postPlayer(Post $post): ?array
    {
        if (filled($post->video_path)) return ['platform' => null, 'video' => asset('storage/'.$post->video_path), 'embed' => null, 'landscape' => false];

        $links = array_filter([$post->video_url]);
        if ($links === []) {
            $blocks = json_decode((string) $post->body, true)['blocks'] ?? [];
            foreach (is_array($blocks) ? $blocks : [] as $block) {
                if (($block['type'] ?? null) === 'embed' && is_string($block['data']['source'] ?? null)) $links[] = $block['data']['source'];
            }
        }
        foreach ($links as $url) {
            if ($link = ReelLink::parse($url)) {
                return [
                    // Yazılardaki YouTube videoları, Shorts bağlantısı değilse yataydır; dosyaların oranını oynatıcı kendisi okur.
                    'landscape' => $link['platform'] === 'youtube' && ! str_contains($url, '/shorts/'),
                    'platform' => $link['platform'], 'video' => null, 'embed' => ReelLink::embedUrl($link['platform'], $link['id'], $link['url']),
                    'thumbnail' => $link['platform'] === 'youtube' ? 'https://i.ytimg.com/vi/'.$link['id'].'/hqdefault.jpg' : null,
                ];
            }
            if (str_starts_with($url, 'https://') && preg_match('/\.(?:mp4|webm|mov|m4v|ogv)\z/i', (string) parse_url($url, PHP_URL_PATH))) {
                return ['platform' => null, 'video' => $url, 'embed' => null, 'landscape' => false];
            }
        }

        return null;
    }

    private static function fromReel(Reel $reel): array
    {
        $user = self::owner($reel);
        $interactive = self::interactive();
        $platform = ReelLink::PLATFORMS[$reel->platform] ?? null;

        return [
            'key' => 'reel-'.$reel->id,
            'platform' => $reel->platform,
            'video' => $reel->video_url,
            'embed' => ReelLink::embedUrl($reel->platform, $reel->external_id, $reel->url),
            'title' => $reel->title,
            'author' => $user?->displayName() ?? $reel->author_name,
            'author_url' => $user ? route('profiles.show', $user) : null,
            'user' => $user,
            'internal' => false,
            'poster' => $reel->thumbnail_url,
            'url' => $reel->url,
            'comments' => (int) $reel->comments_count,
            'comments_url' => $interactive ? route('reels.comments', $reel) : null,
            'like_url' => $interactive ? route('reels.like', $reel) : null,
            'place' => self::channelFromTags((string) $reel->title) ?? ($user?->publicUsername() ? '@'.$user->publicUsername() : $platform),
            'landscape' => false,
            'sound' => null,
        ];
    }

    /** Reels'in altında görünen Ografi üyesi. */
    public static function owner(Reel $reel): ?User
    {
        return ($reel->source ? $reel->source->user : $reel->user) ?? self::defaultUser();
    }

    /** Beğeni ve yorum tabloları kurulu mu? Kurulu değilse akış düğmesiz çalışır. */
    public static function savable(): bool
    {
        return SchemaFeatures::has('reel_bookmarks', 'id');
    }

    /** Kaydedilen reels klasöre konabilir mi? */
    public static function folderable(): bool
    {
        return SchemaFeatures::has('reel_bookmarks', 'bookmark_folder_id');
    }

    /** Üyenin kaydettiği reels, son kaydedilen önde; klasör verilirse yalnız o klasördekiler. */
    public static function saved(User $owner, ?int $folder = null): Collection
    {
        if (! self::savable() || ($folder && ! self::folderable())) return collect();

        return Reel::query()->where('reels.is_active', true)->join('reel_bookmarks', 'reel_bookmarks.reel_id', '=', 'reels.id')
            ->where('reel_bookmarks.user_id', $owner->id)->when($folder, fn (Builder $query) => $query->where('reel_bookmarks.bookmark_folder_id', $folder))
            ->orderByDesc('reel_bookmarks.id')->limit(60)->get(['reels.*']);
    }

    private static function interactive(): bool
    {
        return SchemaFeatures::has('reel_likes', 'id') && SchemaFeatures::has('reel_comments', 'video_path');
    }

    public static function defaultUser(): ?User
    {
        return once(fn () => User::query()->where('username', self::DEFAULT_USERNAME)->first());
    }

    /** Başlıktaki ilk uygun etiketten sitedeki kanalı bulur: "#Tarih" → Tarih, "#TürkTarihi" → Türk Tarihi. */
    private static function channelFromTags(string $title): ?string
    {
        if (! preg_match_all('/#([\p{L}\p{N}_]+)/u', $title, $matches)) return null;
        $key = fn (string $value) => str_replace(['-', '_'], '', Str::slug($value));
        $channels = RedesignData::navigationChannels()->mapWithKeys(fn ($channel) => [$key($channel->name) => $channel->name]);
        foreach ($matches[1] as $tag) {
            if ($channels->has($key($tag))) return $channels->get($key($tag));
        }

        return null;
    }
}
