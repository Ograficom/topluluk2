<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostReaction;
use App\Models\ReputationSetting;
use App\Models\User;
use App\Services\CollectibleService;
use App\Services\ReputationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function updateNote(Request $request): \Illuminate\Http\RedirectResponse
    {
        abort_unless(Schema::hasColumns('users', ['profile_note', 'profile_note_color', 'profile_note_audience', 'profile_note_days']), 503);
        $request->merge(['profile_note' => trim((string) $request->input('profile_note', ''))]);
        $validated = $request->validate([
            'profile_note' => ['required', 'string', 'max:80'],
            'profile_note_color' => ['required', 'string', 'regex:/^(?:theme|white|yellow|pink|purple|blue|green|peach|dark|#[0-9a-fA-F]{6})$/D'],
            'profile_note_audience' => ['required', 'in:public,friends'],
            'profile_note_days' => ['required', 'integer', 'min:1', 'max:10'],
        ]);
        abort_unless(Schema::hasColumn('users', 'profile_note_is_spam'), 503);
        $isSpam = app(\App\Services\ProfileNoteSpamFilter::class)->shouldFlag($validated['profile_note']);
        $request->user()->forceFill([
            'profile_note_is_spam' => $isSpam,
            'profile_note' => $validated['profile_note'],
            'profile_note_color' => $validated['profile_note_color'],
            'profile_note_audience' => $validated['profile_note_audience'],
            'profile_note_days' => (int) $validated['profile_note_days'],
            'profile_note_expires_at' => now()->addDays((int) $validated['profile_note_days']),
        ])->save();

        return redirect()->route('profiles.show', $request->user())->with('status', $isSpam ? 'Profil notun yayınlandı. Yasaklı kelimeler sansürlendi.' : 'Profil notun yayınlandı.');
    }

    public function deleteNote(Request $request): \Illuminate\Http\RedirectResponse
    {
        abort_unless(Schema::hasColumn('users', 'profile_note'), 503);
        $attributes = ['profile_note' => null, 'profile_note_expires_at' => null];
        if (Schema::hasColumn('users', 'profile_note_is_spam')) $attributes['profile_note_is_spam'] = false;
        $request->user()->forceFill($attributes)->save();

        return redirect()->route('profiles.show', $request->user())->with('status', 'Profil notun kaldırıldı.');
    }

    public function show(Request $request, string $identifier): View
    {
        $user = User::query()->where('username', $identifier)->first();

        if (! $user && is_numeric($identifier)) {
            $user = User::query()->find($identifier);
        }

        abort_if(! $user, 404);
        $viewer = $request->user();

        if ($viewer && $viewer->isNot($user)) {
            abort_if(
                $viewer->blockedUsers()->whereKey($user->id)->exists()
                    || $viewer->blockedByUsers()->whereKey($user->id)->exists(),
                404,
            );
        }

        $posts = Post::query()
            ->published()
            ->where(fn (Builder $q) => $q->where('user_id', $user->id)
                ->orWhereHas('coauthors', fn (Builder $authors) => $authors->where('users.id', $user->id)))
            ->when($viewer, fn (Builder $q) => $q->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')))
            ->whereNotIn('user_id', $user->blockedUsers()->select('users.id'))
            ->whereNotIn('user_id', $user->blockedByUsers()->select('users.id'))
            ->with(['user', 'channel', 'advertisement', 'coauthors', 'tagRecords'])
            ->with(['comments' => fn ($query) => $query->with('user')->limit(1)])
            ->withCount('comments')
            ->withCount([
                'reactions as likes_count' => fn (Builder $query) => $query->where('type', PostReaction::LIKE),
                'reactions as dislikes_count' => fn (Builder $query) => $query->where('type', PostReaction::DISLIKE),
            ])
            ->when($viewer, function (Builder $query) use ($viewer): void {
                $query->with(['reactions' => fn (Relation $reactions) => $reactions->where('user_id', $viewer->id)]);
            })
            ->reorder()
            ->orderByRaw('CASE WHEN posts.user_id = ? AND posts.pinned_at IS NOT NULL THEN 0 ELSE 1 END', [$user->id])
            ->orderByRaw('CASE WHEN posts.user_id = ? THEN posts.pinned_at ELSE NULL END DESC', [$user->id])
            ->latest('published_at')
            ->orderByDesc('posts.id')
            ->paginate(10, ['*'], 'posts');
        $posts->getCollection()->each(function (Post $post) use ($user): void {
            // A pin belongs to the profile of the actual post owner, not its coauthors.
            $post->setAttribute('profile_is_pinned', (int) $post->user_id === (int) $user->id && $post->pinned_at !== null);
            if ($post->relationLoaded('reactions')) {
                $post->setAttribute('viewer_reaction', $post->reactions->first()?->type);
            }
        });

        $comments = $user->comments()
            ->with(['post', 'post.channel'])
            ->whereHas('post', fn (Builder $postQuery) => $postQuery->published()
                ->when(! $viewer?->show_adult_content, fn (Builder $query) => $query->where('is_adult', false)))
            ->latest()
            ->paginate(10, ['*'], 'comments');
        $reputationService = app(ReputationService::class);
        $reputationScore = $reputationService->score($user);
        $reputationBadge = $reputationService->badgeFor($reputationScore);

        $earnedRewardBadges = collect(ReputationSetting::current()->reward_badges ?? [])
            ->filter(fn (array $badge): bool => filled($badge['name'] ?? null)
                && ReputationSetting::badgeEarnedByScore($badge, $reputationScore))
            ->sortByDesc(fn (array $badge): int => (int) ($badge['required_points'] ?? 0))
            ->values();

        $taskAwardedBadges = Schema::hasTable('task_completions')
            ? $user->taskCompletions()
                ->whereNotNull('badge')
                ->get()
                ->pluck('badge')
                ->filter(fn ($badge): bool => is_array($badge) && filled($badge['name'] ?? null))
            : collect();
        $earnedRewardBadges = $earnedRewardBadges
            ->concat($taskAwardedBadges)
            ->concat(app(CollectibleService::class)->profileBadges($user))
            ->unique(fn (array $badge): string => (string) ($badge['name'] ?? '').'|'.(string) ($badge['image'] ?? ''))
            ->values();

        $isBlocked = $viewer && $viewer->blockedUsers()->whereKey($user->id)->exists();
        $isFollowing = $viewer && $viewer->following()->whereKey($user->id)->exists();
        $followersCount = $user->followers()->count();
        $followingCount = $user->following()->count();
        $followerColumns = ['users.id', 'users.name', 'users.full_name', 'users.username', 'users.avatar_path', 'users.is_verified', 'users.verification_status'];

        if (Schema::hasColumn('users', 'last_seen_at')) {
            $followerColumns[] = 'users.last_seen_at';
        }

        $profileFollowersQuery = $user->followers()
            ->select($followerColumns)
            ->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->latest('user_follows.created_at');

        $profileFollowers = (clone $profileFollowersQuery)->limit(12)->get();
        $allProfileFollowers = (clone $profileFollowersQuery)->limit(100)->get();

        $topPosition = User::query()
            ->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->orderByDesc('posts_count')
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->search(fn (User $member): bool => $member->is($user));

        $topPosition = $topPosition === false ? null : $topPosition + 1;

        // Display notes immediately; the view renders only server-redacted segments.
        $profileNoteVisible = Schema::hasColumn('users', 'profile_note_is_spam')
            && ($user->profile_note_audience !== 'friends'
                || ($viewer && ($viewer->is($user) || ($isFollowing && $user->following()->whereKey($viewer->id)->exists()))));
        return view('profiles.show', compact('profileNoteVisible',
            'user', 'posts', 'comments', 'isBlocked', 'isFollowing',
            'followersCount', 'followingCount', 'profileFollowers', 'allProfileFollowers', 'topPosition', 'reputationScore', 'reputationBadge', 'earnedRewardBadges',
        ));
    }
}
