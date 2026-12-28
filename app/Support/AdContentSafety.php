<?php

namespace App\Support;

use App\Models\Advertisement;
use App\Models\Comment;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Services\ProfileNoteSpamFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class AdContentSafety
{
    private const ALLOWED = self::class.':allowed';

    public static function allows(): bool
    {
        return self::decision() === 'eligible';
    }

    public static function decision(): string
    {
        return request()->attributes->get(self::ALLOWED, 'unreviewed_page');
    }

    public static function isGoogle(Advertisement $ad): bool
    {
        return preg_match('~adsbygoogle|googlesyndication\.com|googleadservices\.com|doubleclick\.net~i', (string) $ad->html_code) === 1;
    }

    public static function marketingConsent(): bool
    {
        $raw = request()->cookie('ografi_cookie_consent');
        if (! is_string($raw)) return false;
        $value = json_decode($raw, true);
        if (! is_array($value) || ($value['version'] ?? null) !== 2
            || ($value['categories']['marketing'] ?? null) !== true
            || ! is_string($value['updatedAt'] ?? null)) return false;
        try {
            $timestamp = new \DateTimeImmutable($value['updatedAt']);
            $age = now()->getTimestamp() - $timestamp->getTimestamp();
            return $age >= 0 && $age < 15552000;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function campaignDecision(Advertisement $ad, ?string $placement = null): string
    {
        if (! self::allows()) return self::decision();
        if (! $ad->exists || $ad->status !== 'approved' || ! $ad->starts_at || ! $ad->ends_at
            || $ad->starts_at->isFuture() || ! $ad->ends_at->isFuture()
            || ($ad->billing_type !== 'free' && ($ad->payment_status !== 'paid' || $ad->spent_amount >= $ad->total_budget))) {
            return 'campaign_inactive';
        }
        $field = match ($placement) {
            'feed' => 'show_in_feed',
            'sidebar' => 'show_in_sidebar_widget',
            'header' => 'show_above_header',
            'recommendations' => 'show_above_recommendations',
            default => null,
        };
        if ($field && ! $ad->{$field}) return 'placement_disabled';

        try {
            $settings = SiteSetting::current();
            $words = array_merge((array) $settings?->post_spam_words, (array) $settings?->comment_spam_words);
            $post = $ad->relationLoaded('post') ? $ad->post : $ad->post()->first();
            if (! $post || self::postBlocked($post, $words, $words)
                || self::matches(implode(' ', [$ad->title, $ad->description, $ad->button_text, $ad->advertiser_company_name, $ad->html_code]), $words)) {
                return 'campaign_restricted';
            }
            // Google placements request only non-personalized ads. Google determines regional
            // eligibility, including limited/no fill without certified CMP signals.
            // Local marketing consent remains mandatory and is not a TCF signal.
            if (filled($ad->html_code) && ! self::marketingConsent()) return 'marketing_consent_missing';

            return 'eligible';
        } catch (\Throwable $exception) {
            report($exception);
            return 'check_failed';
        }
    }

    public static function allowsCampaign(Advertisement $ad, ?string $placement = null): bool
    {
        return self::campaignDecision($ad, $placement) === 'eligible';
    }

    public static function campaigns(string $placement, int $limit = 1): Collection
    {
        return self::selectCampaigns($placement, $limit, false);
    }

    /** Layout selection is distinct from delivery: an active slot can exist without loading an ad. */
    public static function placementCampaigns(string $placement, int $limit = 1): Collection
    {
        if (auth()->user()?->isPro() || ! request()->routeIs(
            'posts.index', 'posts.show', 'channels.index', 'channels.show',
            'tags.index', 'tags.show', 'members.index', 'profiles.show', 'legacy.rating-users'
        ) || request()->filled('q')) return collect();

        return self::selectCampaigns($placement, $limit, true);
    }

    private static function selectCampaigns(string $placement, int $limit, bool $includeWaiting): Collection
    {
        if (! $includeWaiting && ! self::allows()) return collect();
        $column = match ($placement) {
            'feed' => 'show_in_feed',
            'sidebar' => 'show_in_sidebar_widget',
            'header' => 'show_above_header',
            'recommendations' => 'show_above_recommendations',
            default => null,
        };
        if ($column === null) return collect();
        try {
            $query = Advertisement::query()->deliverable()->where($column, true)->with(['user', 'post']);
            if ($placement === 'sidebar') $query->latest('starts_at')->orderByDesc('id');
            else $query->inRandomOrder();

            $candidates = $query->limit(30)->get()->map(fn (Advertisement $ad) => [
                'ad' => $ad, 'decision' => self::campaignDecision($ad, $placement),
            ]);
            $eligible = $candidates->filter(fn ($item) => $item['decision'] === 'eligible');
            if ($includeWaiting && $eligible->count() < $limit) {
                $eligible = $eligible->concat($candidates->filter(fn ($item) => in_array(
                    $item['decision'], ['marketing_consent_missing', 'unreviewed_page', 'cmp_not_configured'], true
                )));
            }

            return collect($eligible->take($limit)->pluck('ad')->values()->all());
        } catch (\Throwable $exception) {
            report($exception);
            return collect();
        }
    }

    /**
     * Reels içinde açılan kutunun reklamları. Kutu yalnız görsel ve düğme taşır (HTML/Google kodu çalışmaz), bu yüzden
     * sayfa incelemesi aranmaz; yayın koşulları, yasaklı kelimeler ve PRO'nun reklamsızlığı burada da geçerlidir.
     */
    public static function reelsCampaigns(int $limit = 5): Collection
    {
        if (auth()->user()?->isPro() || ! SchemaFeatures::has('advertisements', 'show_in_reels')) return collect();
        try {
            $settings = SiteSetting::current();
            $words = array_merge((array) $settings?->post_spam_words, (array) $settings?->comment_spam_words);

            return Advertisement::query()->deliverable()->where('show_in_reels', true)->with(['user', 'post'])->inRandomOrder()->limit(30)->get()
                ->filter(fn (Advertisement $ad) => $ad->imageUrl() !== null && $ad->post && ! self::postBlocked($ad->post, $words, $words)
                    && ! self::matches(implode(' ', [$ad->title, $ad->description, $ad->button_text, $ad->advertiser_company_name]), $words))
                ->take($limit)->values();
        } catch (\Throwable $exception) {
            report($exception);
            return collect();
        }
    }

    // Only reviewed public feed and post-detail render paths may request ads.
    public static function prepare(iterable $posts, iterable $similarPosts = []): void
    {
        $attributes = request()->attributes;
        $attributes->set(self::ALLOWED, 'unreviewed_page');

        if (auth()->user()?->isPro()) {
            $attributes->set(self::ALLOWED, 'pro_user');
            return;
        }
        if (! request()->routeIs('posts.index', 'posts.show') || request()->filled('q')) {
            return;
        }

        try {
            $primary = collect(is_array($posts) ? $posts : iterator_to_array($posts, false));
            if ($primary->isEmpty() || $primary->contains(fn ($post) => $post instanceof Post && $post->advertisement_id)) {
                $attributes->set(self::ALLOWED, 'no_eligible_primary_content');
                return;
            }

            $settings = SiteSetting::current();
            $words = (array) $settings?->post_spam_words;
            $commentWords = (array) $settings?->comment_spam_words;
            $sidebarPosts = self::sidebarPosts();
            $sidebarComments = self::sidebarComments();

            // The redesigned sidebar renders at most two comments and obeys widget switches.
            // Review the same visible records; hidden widgets must not suppress unrelated ads.
            // The legacy mobile panel still renders the full collections, so keep its checks.
            if (\Illuminate\Support\Facades\View::shared('redesign', false)) {
                $widgets = SidebarWidgets::states($settings);
                $sidebarPosts = $widgets['posts'] ? $sidebarPosts : collect();
                if (auth()->check()) {
                    $sidebarPosts = $sidebarPosts->reject(fn (Post $post) => FeedFilters::hides($post, auth()->user()));
                }
                $sidebarComments = $widgets['comments'] ? $sidebarComments->take(2) : collect();
            }

            $allPosts = $primary->concat($similarPosts)->concat($sidebarPosts)->unique('id');
            foreach ($allPosts as $post) {
                if (! $post instanceof Post || self::postBlocked($post, $words, $commentWords)) {
                    $attributes->set(self::ALLOWED, 'restricted_post');
                    return;
                }
            }

            foreach ($sidebarComments as $comment) {
                if (self::commentBlocked($comment, $commentWords)
                    || ! $comment->post || self::postBlocked($comment->post, $words, $commentWords)) {
                    $attributes->set(self::ALLOWED, 'restricted_comment');
                    return;
                }
            }

            // Also deny if any flagged comment belongs to the main detail post, even if moderation hides it.
            if (request()->routeIs('posts.show')
                && Comment::query()->whereIn('post_id', $primary->pluck('id'))->where('is_spam', true)->exists()) {
                $attributes->set(self::ALLOWED, 'restricted_comment');
                return;
            }

            $attributes->set(self::ALLOWED, 'eligible');
        } catch (\Throwable $exception) {
            // Fail closed on moderation/query failures, without breaking content rendering.
            $attributes->set(self::ALLOWED, 'check_failed');
            report($exception);
        }
    }

    /**
     * RSS ile başka sitelerden otomatik alınan yazılar Google'ın "kopyalanmış içerik" kuralına
     * (Google Publisher Policies: replicated content) takılır: bu yazıların sayfasında ve akışta
     * yanlarında reklam istenmez. İstek başına bir kez sorgulanır.
     */
    public static function rssImported(Post $post): bool
    {
        static $ids = null;
        if ($ids === null) {
            try {
                $ids = array_flip(\App\Models\RssItem::query()->whereNotNull('published_post_id')->pluck('published_post_id')->map(fn ($id) => (int) $id)->all());
            } catch (\Throwable $exception) {
                report($exception);
                $ids = [];
            }
        }

        return isset($ids[(int) $post->id]);
    }

    public static function postBlocked(Post $post, array $words, array $commentWords, int $depth = 0): bool
    {
        if ($post->is_adult || $post->is_spam || $post->ads_blocked
            || ! $post->is_published || $post->audience !== 'public'
            || $post->adultImageUrls() !== []
            || self::rssImported($post)) {
            return true;
        }

        $body = json_decode((string) $post->body, true);
        $bodyStrings = [];
        if (is_array($body)) {
            array_walk_recursive($body, static function ($value) use (&$bodyStrings): void {
                if (is_string($value)) {
                    $bodyStrings[] = $value;
                }
            });
        }

        $text = implode(' ', [
            $post->title, $post->excerpt, $post->body, $post->meta_description,
            $post->content_source, $post->location, implode(' ', $bodyStrings),
            implode(' ', (array) $post->tags),
        ]);
        if (self::matches($text, $words)) {
            return true;
        }

        if ($post->relationLoaded('comments')) {
            foreach ($post->comments as $comment) {
                if (self::commentBlocked($comment, $commentWords)) {
                    return true;
                }
            }
        }

        // A quoted post is also part of the visible page. Unknown or cyclic sources are unsafe.
        if ($post->quoted_post_id) {
            if ($depth >= 3) {
                return true;
            }
            $source = $post->relationLoaded('quotedPost') ? $post->quotedPost : $post->quotedPost()->first();
            if (! $source || self::postBlocked($source, $words, $commentWords, $depth + 1)) {
                return true;
            }
        }

        return false;
    }

    public static function commentBlocked(Comment $comment, array $words): bool
    {
        if ($comment->is_spam || self::matches((string) $comment->body, $words)) {
            return true;
        }
        if ($comment->relationLoaded('replies')) {
            foreach ($comment->replies as $reply) {
                if (self::commentBlocked($reply, $words)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function matches(string $text, array $words): bool
    {
        if ($words === []) {
            return false;
        }
        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        foreach (app(ProfileNoteSpamFilter::class)->segments($plain, $words) as $segment) {
            if ($segment['masked']) {
                return true;
            }
        }

        return false;
    }

    // Reuse exactly the same sidebar records during rendering; do not query a different set.
    public static function sidebarPosts(): Collection
    {
        $key = self::class.':sidebarPosts';
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $viewer = auth()->user();
            $attributes->set($key, Post::query()->published()->with('user')
                ->when(! $viewer?->show_adult_content, fn ($query) => $query->where('is_adult', false))
                ->withCount('comments')->withCount([
                    'reactions as likes_count' => fn ($query) => $query->where('type', \App\Models\PostReaction::LIKE),
                ])->orderByDesc('views')->limit(4)->get());
        }

        return $attributes->get($key);
    }

    public static function sidebarComments(): Collection
    {
        $key = self::class.':sidebarComments';
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $viewer = auth()->user();
            $attributes->set($key, Comment::query()->with(['user', 'post'])
                ->whereHas('post', fn (Builder $query) => $query->published()
                    ->when(! $viewer?->show_adult_content, fn (Builder $query) => $query->where('is_adult', false))
                    ->when($viewer, fn (Builder $query) => $query
                        ->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                        ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id'))))
                ->orderByDesc(Post::query()->selectRaw('count(*)')->whereColumn('posts.id', 'comments.post_id'))
                ->latest('comments.created_at')->limit(5)->get());
        }

        return $attributes->get($key);
    }
}
