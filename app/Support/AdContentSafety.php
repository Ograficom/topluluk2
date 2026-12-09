<?php

namespace App\Support;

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
        return request()->attributes->get(self::ALLOWED) === true;
    }

    // Only reviewed public feed and post-detail render paths may request ads.
    public static function prepare(iterable $posts, iterable $similarPosts = []): void
    {
        $attributes = request()->attributes;
        $attributes->set(self::ALLOWED, false);

        if (! request()->routeIs('posts.index', 'posts.show') || auth()->user()?->isPro()
            || request()->filled('q')) {
            return;
        }

        try {
            $primary = collect(is_array($posts) ? $posts : iterator_to_array($posts, false));
            if ($primary->isEmpty() || $primary->contains(fn ($post) => $post instanceof Post && $post->advertisement_id)) {
                return;
            }

            $settings = SiteSetting::current();
            $words = (array) $settings?->post_spam_words;
            $commentWords = (array) $settings?->comment_spam_words;
            $allPosts = $primary->concat($similarPosts)->concat(self::sidebarPosts());
            foreach ($allPosts as $post) {
                if (! $post instanceof Post || self::postBlocked($post, $words, $commentWords)) {
                    return;
                }
            }

            foreach (self::sidebarComments() as $comment) {
                if (self::commentBlocked($comment, $commentWords)
                    || ! $comment->post || self::postBlocked($comment->post, $words, $commentWords)) {
                    return;
                }
            }

            // Also deny if any flagged comment belongs to the main detail post, even if moderation hides it.
            if (request()->routeIs('posts.show')
                && Comment::query()->whereIn('post_id', $primary->pluck('id'))->where('is_spam', true)->exists()) {
                return;
            }

            $attributes->set(self::ALLOWED, true);
        } catch (\Throwable $exception) {
            // Fail closed on moderation/query failures, without breaking content rendering.
            report($exception);
        }
    }

    public static function postBlocked(Post $post, array $words, array $commentWords, int $depth = 0): bool
    {
        if ($post->is_adult || $post->is_spam || $post->ads_blocked
            || ! $post->is_published || $post->audience !== 'public'
            || $post->adultImageUrls() !== []) {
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
