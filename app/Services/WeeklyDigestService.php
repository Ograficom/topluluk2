<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostReaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Haftalık e-posta özeti için okura göre seçilmiş yazılar. */
class WeeklyDigestService
{
    public const LIMIT = 5;

    /** @return array{personal: bool, posts: Collection<int, Post>} */
    public function postsFor(User $user): array
    {
        $since = now()->subDays(7);
        $base = fn () => Post::query()
            ->where('is_published', true)->where('is_spam', false)->where('is_draft', false)
            ->whereNull('advertisement_id')->whereNull('quoted_post_id')
            ->where('posts.audience', 'public')
            ->whereBetween('published_at', [$since, now()])
            ->where('posts.user_id', '<>', $user->id)
            ->when(! $user->show_adult_content, fn (Builder $query) => $query->where('is_adult', false))
            ->whereNotIn('posts.user_id', $user->blockedUsers()->select('users.id'))
            ->whereNotIn('posts.user_id', $user->blockedByUsers()->select('users.id'))
            ->with(['user', 'channel'])
            ->withCount([
                'comments' => fn (Builder $query) => $query->where('is_spam', false),
                'reactions as likes_count' => fn (Builder $query) => $query->where('type', PostReaction::LIKE),
            ]);

        $personal = $base()->where(fn (Builder $query) => $query
                ->whereIn('posts.user_id', $user->following()->select('users.id'))
                ->orWhereIn('posts.channel_id', $user->channels()->select('channels.id'))
                ->orWhereHas('tagRecords', fn (Builder $tags) => $tags->whereIn('tags.id', $user->followedTags()->select('tags.id'))))
            ->limit(200)->get();

        $rank = fn (Collection $posts) => $posts
            ->sortByDesc(fn (Post $post) => (int) $post->views + ((int) $post->likes_count * 5) + ((int) $post->comments_count * 3))
            ->take(self::LIMIT)->values();

        if ($personal->isNotEmpty()) {
            return ['personal' => true, 'posts' => $rank($personal)];
        }

        // Henüz kimseyi takip etmeyenlere haftanın sitedeki öne çıkanları.
        return ['personal' => false, 'posts' => $rank($base()->orderByDesc('views')->limit(50)->get())];
    }
}
