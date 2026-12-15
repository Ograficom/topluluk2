<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentReaction;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\User;
use App\Services\CommentSpamFilter;
use App\Notifications\SiteActivityNotification;
use App\Services\AdminNotificationService;
use App\Services\UserNotificationService;
use App\Support\Reactions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PostInteractionController extends Controller
{
    public function react(Request $request, Post $post, string $type): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        abort_unless(in_array($type, [PostReaction::LIKE, PostReaction::DISLIKE], true), 404);
        $this->ensurePublished($post);

        // Yeni tasarım: emoji tepkisi. 👎 beğenmeme, ötekiler beğeni sayılır (config/redesign.php).
        $emoji = $request->input('emoji');
        if ($emoji !== null) {
            abort_unless(is_string($emoji), 422);
            $emoji = \App\Support\CustomReactions::tokenFor($emoji);
            if (! Reactions::isAllowed($emoji)) {
                $mine = $post->reactions()->where('user_id', $request->user()->id)->first()?->emoji;
                abort_unless(Reactions::hasEmojiColumn('post_reactions') && (($mine !== null && $emoji === Reactions::display($mine)) || \App\Support\CustomReactions::allowed($emoji, $request->user(), $mine)), 403);
            }
            $type = Reactions::typeFor($emoji);
        }
        $storesEmoji = Reactions::hasEmojiColumn('post_reactions');

        $notifyLike = false;
        $likeRemoved = false;
        $reactionAdded = false;

        DB::transaction(function () use ($request, $post, $type, $emoji, $storesEmoji, &$notifyLike, &$likeRemoved, &$reactionAdded): void {
            $reaction = PostReaction::query()
                ->where('post_id', $post->id)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            $sameReaction = $reaction && ($emoji !== null && $storesEmoji
                ? Reactions::display($reaction->emoji, $reaction->type) === $emoji
                : $reaction->type === $type);

            if ($sameReaction) {
                $likeRemoved = $reaction->type === PostReaction::LIKE;
                $reaction->delete();

                return;
            }

            if ($reaction) {
                $wasLike = $reaction->type === PostReaction::LIKE;
                $likeRemoved = $wasLike && $type !== PostReaction::LIKE;
                $reaction->update(['type' => $type] + ($storesEmoji ? ['emoji' => $emoji] : []));
                $notifyLike = ! $wasLike && $type === PostReaction::LIKE;

                return;
            }

            PostReaction::create([
                'post_id' => $post->id,
                'user_id' => $request->user()->id,
                'type' => $type,
            ] + ($storesEmoji ? ['emoji' => $emoji] : []));

            $notifyLike = $type === PostReaction::LIKE;
            $reactionAdded = true;
        });

        if ($reactionAdded) app(\App\Services\GoogleAnalyticsMeasurement::class)->recordForPost($request, $post, 'post_reaction_added');

        if ($post->user && ! $post->user->is($request->user())) {
            $reputation = app(\App\Services\ReputationService::class);
            $eventKey = 'post-like:'.$post->id.':'.$request->user()->id;
            if ($notifyLike) $reputation->award($post->user, \App\Services\ReputationService::POST_LIKED, $eventKey, 'Yazısı beğenildi', Post::class, $post->id);
            if ($likeRemoved) $reputation->revoke($post->user, \App\Services\ReputationService::POST_LIKED, $eventKey, 'Yazı beğenisi geri alındı', Post::class, $post->id);
        }

        if (
            $notifyLike
            && $post->user
            && ! $post->user->is($request->user())
        ) {
            UserNotificationService::send(
                $post->user,
                'likes',
                'Yazın beğenildi',
                $request->user()->displayName().' yazını beğendi: '.$post->title,
                route('posts.show', $post),
            );
        }

        if ($request->expectsJson()) {
            $mine = $post->reactions()->where('user_id', $request->user()->id)->first();

            return response()->json([
                'reaction' => $mine?->type,
                'emoji' => $mine ? Reactions::display($mine->emoji, $mine->type) : null,
                'likes' => $post->reactions()->where('type', PostReaction::LIKE)->count(),
                'dislikes' => $post->reactions()->where('type', PostReaction::DISLIKE)->count(),
                'reactions' => Reactions::forPost($post->id),
            ]);
        }
        return back();
    }

    private function ensureQuoteSource(Request $request, Post $post): void
    {
        abort_unless(Post::query()->published()->whereKey($post->id)->exists() && ! $post->advertisement_id && $post->audience !== 'friends', 404);
        abort_if($post->is_adult && ! $request->user()->show_adult_content, 404);
        abort_if($request->user()->blockedUsers()->whereKey($post->user_id)->exists()
            || $request->user()->blockedByUsers()->whereKey($post->user_id)->exists(), 404);
    }

    public function quoteForm(Request $request, Post $post): \Illuminate\View\View
    {
        $this->ensureQuoteSource($request, $post);
        return view('posts.create', [
            'quoteSource' => $post,
            'user' => $request->user(),
            'channels' => \App\Models\Channel::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function repost(Request $request, Post $post): RedirectResponse
    {
        $this->ensureQuoteSource($request, $post);

        try {
            return app(PostController::class)->publishPost($request, $post);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('posts.reposts.create', $post));
        }
    }

    public function comment(Request $request, Post $post): RedirectResponse
    {
        $this->ensurePublished($post);
        // Ayarlar > Hesap ayarları > Yorumlar: yazar yorumları kapattıysa ya da yalnız takipçilerine açtıysa.
        if (! \App\Support\CommentPolicy::allows($request->user(), $post)) {
            throw ValidationException::withMessages(['body' => \App\Support\CommentPolicy::reason($post) ?? 'Bu yazıya yorum yapamazsın.']);
        }

        $validated = $request->validate([
            'body' => ['required_without:images', 'nullable', 'string', 'max:5000'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ]);

        $parent = null;

        if (filled($validated['parent_id'] ?? null)) {
            $parent = Comment::query()
                ->where('post_id', $post->id)
                ->whereNull('parent_id')
                ->find($validated['parent_id']);

            if (! $parent) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Yanıt verilecek yorum bu yazıda bulunamadı.',
                ]);
            }
        }

        $isSpam = app(CommentSpamFilter::class)->shouldFlag($request->user()->id, $validated['body'] ?? '');

        $imagePaths = [];

        foreach ($request->file('images', []) as $image) {
            $path = $image->store('comments', 'public');

            if (! $path) {
                throw new \RuntimeException('The comment image could not be stored.');
            }

            $imagePaths[] = $path;
        }

        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'parent_id' => $parent?->id,
            'body' => $validated['body'] ?? '',
            'images' => $imagePaths,
            'is_spam' => $isSpam,
        ]);

        if (! $isSpam) app(\App\Services\GoogleAnalyticsMeasurement::class)->recordForPost($request, $post, 'comment_published');

        AdminNotificationService::sendToAdmins(
            $isSpam ? 'İncelenecek spam yorum' : 'Yeni yorum',
            $request->user()->displayName().' yorum gönderdi: '.str($validated['body'] ?? 'Görsel içeren yorum')->limit(100),
            \App\Filament\Resources\Comments\CommentResource::getUrl(),
        );

        if (! $isSpam && $post->audience !== 'friends') {
            UserNotificationService::notifyMentions(
                $request->user(),
                (string) ($validated['body'] ?? ''),
                route('posts.show', $post).'#comment-'.$comment->id,
            );

            $recipient = $parent?->user ?? $post->user;
            if ($recipient && ! $recipient->is($request->user())) {
                UserNotificationService::send(
                    $recipient,
                    'replies',
                    $parent ? 'Yorumuna yanıt geldi' : 'Yazına yeni yorum',
                    $request->user()->displayName().' yorum yaptı: '.str($validated['body'] ?? 'Bir görsel paylaştı')->limit(100),
                    route('posts.show', $post).'#comment-'.$comment->id,
                );
            }
        }

        return redirect()->route('posts.show', $post)
            ->withFragment('comment-'.$comment->id)
            ->with('status', $isSpam ? 'Yorumun spam filtresine takıldı ve yönetici incelemesine alındı.' : 'Yorumun yayınlandı.');
    }

    public function moderateComments(Request $request, Post $post): RedirectResponse
    {
        abort_unless($request->user()->is_admin, 403);
        $this->ensurePublished($post);

        $validated = $request->validate([
            'action' => ['required', 'in:delete'],
            'selected_comments' => ['required', 'array', 'min:1', 'max:100'],
            'selected_comments.*' => ['required', 'integer', 'distinct', 'exists:comments,id'],
        ]);
        $selectedIds = array_map('intval', $validated['selected_comments']);
        $selectedComments = $post->comments()->whereIn('id', $selectedIds)->get();

        if ($selectedComments->count() !== count($selectedIds)) {
            throw ValidationException::withMessages([
                'selected_comments' => 'Seçilen yorumlardan biri bu yazıda bulunamadı.',
            ]);
        }

        $commentIds = array_merge(
            $selectedIds,
            Comment::query()->whereIn('parent_id', $selectedIds)->pluck('id')->all(),
        );
        $imagePaths = Comment::query()
            ->whereIn('id', $commentIds)
            ->get()
            ->flatMap(fn (Comment $comment): array => $comment->images ?? [])
            ->filter(fn (string $path): bool => Storage::disk('public')->exists($path))
            ->all();

        DB::transaction(fn () => $post->comments()->whereIn('id', $selectedIds)->delete());

        if ($imagePaths !== [] && ! Storage::disk('public')->delete($imagePaths)) {
            throw new \RuntimeException('One or more deleted comment images could not be removed.');
        }

        return redirect()->route('posts.show', $post)->withFragment('comments')->with('status', 'Seçilen yorumlar silindi.');
    }

    public function updateComment(Request $request, Post $post, Comment $comment): RedirectResponse
    {
        $this->ensurePublished($post);
        abort_unless($comment->post_id === $post->id, 404);
        abort_unless($request->user()->is($comment->user) || $request->user()->is_admin, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $comment->update(['body' => $validated['body']]);

        return redirect()
            ->route('posts.show', $post)
            ->withFragment('comment-'.$comment->id)
            ->with('status', 'Yorum güncellendi.');
    }

    public function reactToComment(Request $request, Post $post, Comment $comment): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->ensurePublished($post);
        abort_unless($comment->post_id === $post->id, 404);

        // Yeni tasarım: yorumda da emoji tepkisi; emojisiz istek eskisi gibi beğeniyi açar ya da kapatır.
        $emoji = $request->input('emoji');
        abort_unless($emoji === null || is_string($emoji), 422);
        if ($emoji !== null) $emoji = \App\Support\CustomReactions::tokenFor($emoji);
        if ($emoji !== null && ! Reactions::isAllowed($emoji)) {
            $mine = CommentReaction::query()->where('comment_id', $comment->id)->where('user_id', $request->user()->id)->first()?->emoji;
            abort_unless(Reactions::hasEmojiColumn('comment_reactions') && (($mine !== null && $emoji === Reactions::display($mine)) || \App\Support\CustomReactions::allowed($emoji, $request->user(), $mine)), 403);
        }
        if (! Reactions::hasEmojiColumn('comment_reactions')) {
            $emoji = null;
        }

        $removed = false;
        $changed = false;
        DB::transaction(function () use ($request, $comment, $emoji, &$removed, &$changed): void {
            $reaction = CommentReaction::query()
                ->where('comment_id', $comment->id)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            if ($reaction && ($emoji === null || Reactions::display($reaction->emoji) === $emoji)) {
                $removed = true;
                $reaction->delete();
                return;
            }

            if ($reaction) {
                $changed = true;
                $reaction->update(['emoji' => $emoji]);
                return;
            }

            CommentReaction::create([
                'comment_id' => $comment->id,
                'user_id' => $request->user()->id,
            ] + ($emoji !== null ? ['emoji' => $emoji] : []));
        });

        if (! $removed && ! $changed && ! $comment->is_spam) app(\App\Services\GoogleAnalyticsMeasurement::class)->recordForPost($request, $post, 'comment_reaction_added');

        if (! $changed && $comment->user && ! $comment->user->is($request->user())) {
            $reputation = app(\App\Services\ReputationService::class);
            $eventKey = 'comment-like:'.$comment->id.':'.$request->user()->id;
            if ($removed) $reputation->revoke($comment->user, \App\Services\ReputationService::COMMENT_LIKED, $eventKey, 'Yorum beğenisi geri alındı', Comment::class, $comment->id);
            else $reputation->award($comment->user, \App\Services\ReputationService::COMMENT_LIKED, $eventKey, 'Yorumu beğenildi', Comment::class, $comment->id);
        }

        if ($request->expectsJson()) {
            $mine = CommentReaction::query()->where('comment_id', $comment->id)->where('user_id', $request->user()->id)->first();

            return response()->json([
                'emoji' => $mine ? Reactions::display($mine->emoji) : null,
                'reactions' => Reactions::forComments([$comment->id])[$comment->id] ?? [],
            ]);
        }

        return back();
    }

    private function ensurePublished(Post $post): void
    {
        abort_unless(
            $post->is_published && (! $post->published_at || $post->published_at->isPast()),
            404,
        );
    }
}
