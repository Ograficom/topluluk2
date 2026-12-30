<?php

namespace App\Http\Controllers;

use App\Models\Reel;
use App\Models\ReelComment;
use App\Models\ReelCommentLike;
use App\Models\ReelLike;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\CommentSpamFilter;
use App\Services\UserNotificationService;
use App\Support\CustomReactions;
use App\Support\Reactions;
use App\Support\ReelFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Sosyal medyadan gelen reels'e sitede verilen beğeniler ve yazılan yorumlar. */
class ReelInteractionController extends Controller
{
    private const PER_PAGE = 30;
    private const VIDEOS_PER_HOUR = 10;

    public function like(Request $request, Reel $reel): JsonResponse
    {
        $this->ensureVisible($reel);

        return $this->react($request, ReelLike::class, 'reel_id', $reel->id, Reactions::forReels(...));
    }

    /** Videoyu favorilere ekler ya da çıkarır. */
    public function save(Request $request, Reel $reel): JsonResponse
    {
        abort_unless(ReelFeed::savable(), 404);
        $this->ensureVisible($reel);
        $id = $request->user()->id;
        $saved = ! $reel->savedBy()->whereKey($id)->exists();
        if ($saved) $reel->savedBy()->syncWithoutDetaching([$id]);
        else $reel->savedBy()->detach($id);

        return response()->json(['bookmarked' => $saved, 'message' => $saved ? 'Video favorilerine eklendi.' : 'Video favorilerinden kaldırıldı.']);
    }

    /**
     * Tepki ver, değiştir ya da geri al. Emojisiz istek beğeniyi açıp kapatır; aynı emoji yeniden seçilirse tepki geri alınır.
     *
     * @param  class-string<ReelLike|ReelCommentLike>  $model
     */
    private function react(Request $request, string $model, string $column, int $id, \Closure $summary): JsonResponse
    {
        $user = $request->user();
        $key = [$column => $id, 'user_id' => $user->id];
        $current = $model::query()->where($key)->first();
        $shown = $current ? Reactions::display($current->emoji) : null;

        $emoji = $request->input('emoji');
        abort_unless($emoji === null || is_string($emoji), 422);
        $stores = Reactions::hasEmojiColumn((new $model)->getTable());
        if ($emoji !== null) {
            $emoji = CustomReactions::tokenFor($emoji);
            abort_unless(Reactions::isAllowed($emoji) || ($stores && ($emoji === $shown || CustomReactions::allowed($emoji, $user, $current?->emoji))), 403);
        }

        if ($current && ($emoji === null || ! $stores || $emoji === $shown)) $model::query()->where($key)->delete();
        elseif ($current) $current->update(['emoji' => $emoji]);
        else $model::query()->createOrFirst($key, $stores ? ['emoji' => $emoji] : []);

        $mine = $model::query()->where($key)->first();
        $reactions = $summary([$id])[$id] ?? [];

        return response()->json([
            'reaction' => $mine ? 'like' : null,
            'emoji' => $mine ? Reactions::display($mine->emoji) : null,
            'likes' => array_sum(array_column($reactions, 'count')),
            'reactions' => $reactions,
        ]);
    }

    /** Yorumlar yeniden eskiye, sabitlenen başta; ?ust=ID ile o yorumun yanıtları eskiden yeniye. */
    public function comments(Request $request, Reel $reel): JsonResponse
    {
        $this->ensureVisible($reel);
        $viewer = $request->user();
        $cursor = $request->integer('once');
        $query = fn () => $this->visibleComments($reel, $viewer);

        if ($parent = $request->integer('ust')) {
            $comments = $query()->where('parent_id', $parent)->where('id', '>', $cursor)->oldest('id')->limit(self::PER_PAGE + 1)->get();
        } else {
            $comments = $query()->whereNull('parent_id')->whereNull('pinned_at')->when($cursor > 0, fn ($q) => $q->where('id', '<', $cursor))
                ->latest('id')->limit(self::PER_PAGE + 1)->get();
        }
        $page = $comments->take(self::PER_PAGE);
        if (! $parent && $cursor === 0) $page = $query()->whereNotNull('pinned_at')->get()->concat($page);

        return response()->json([
            'html' => $this->html($reel, $page, $viewer),
            'more' => $comments->count() > self::PER_PAGE,
            'surum' => ReelFeed::version(),
            'count' => $this->total($reel),
        ]);
    }

    public function comment(Request $request, Reel $reel): JsonResponse
    {
        $this->ensureVisible($reel);
        $user = $request->user();
        $owner = ReelFeed::owner($reel);
        if ($owner && $this->blocked($user, $owner)) throw ValidationException::withMessages(['body' => 'Bu videoya yorum yapamazsın.']);

        $data = $request->validate([
            'body' => ['required_without:video', 'nullable', 'string', 'max:1000'],
            'parent_id' => ['required_with:video', 'nullable', 'integer'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:51200'],
        ], [
            'body.required_without' => 'Bir yorum yaz.', 'body.max' => 'Yorum en fazla 1000 karakter olabilir.',
            'parent_id.required_with' => 'Video yalnızca yanıtlara eklenebilir.',
            'video.mimetypes' => 'Video MP4, WEBM ya da MOV olmalı.', 'video.max' => 'Video en fazla 50 MB olabilir.', 'video.uploaded' => 'Video yüklenemedi. Daha küçük bir video dene.',
        ]);
        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '' && ! $request->hasFile('video')) throw ValidationException::withMessages(['body' => 'Bir yorum yaz.']);

        // Yanıta yanıt da aynı yorumun altında durur.
        $target = filled($data['parent_id'] ?? null) ? $reel->comments()->whereHas('user')->with('user')->find($data['parent_id']) : null;
        if (filled($data['parent_id'] ?? null) && ! $target) throw ValidationException::withMessages(['parent_id' => 'Yanıtladığın yorum silinmiş.']);
        if ($target && $this->blocked($user, $target->user)) throw ValidationException::withMessages(['parent_id' => 'Bu üyeye yanıt veremezsin.']);

        if ($body !== '' && app(CommentSpamFilter::class)->shouldFlag($user->id, $body)) {
            throw ValidationException::withMessages(['body' => 'Yorumun spam filtresine takıldı.']);
        }

        $path = null;
        if ($request->hasFile('video')) {
            if (! RateLimiter::attempt('reel-video:'.$user->id, self::VIDEOS_PER_HOUR, fn () => true, 3600)) {
                throw ValidationException::withMessages(['video' => 'Bir saatte en fazla '.self::VIDEOS_PER_HOUR.' videolu yanıt gönderebilirsin.']);
            }
            $path = $request->file('video')->store(ReelComment::VIDEO_DIR, 'public');
            if (! $path) throw ValidationException::withMessages(['video' => 'Video kaydedilemedi. Biraz sonra yeniden dene.']);
        }

        $comment = $reel->comments()->create([
            'user_id' => $user->id, 'parent_id' => $target ? ($target->parent_id ?? $target->id) : null, 'body' => $body, 'video_path' => $path,
        ]);
        $comment->setRelation('user', $user);
        $this->notify($reel, $comment, $target, $owner);

        return response()->json([
            'html' => $this->html($reel, [$comment], $user), 'count' => $this->total($reel), 'id' => $comment->id, 'parent' => $comment->parent_id,
        ], 201);
    }

    public function likeComment(Request $request, ReelComment $comment): JsonResponse
    {
        $this->ensureVisible($comment->reel);

        return $this->react($request, ReelCommentLike::class, 'reel_comment_id', $comment->id, Reactions::forReelComments(...));
    }

    /** Videonun sahibi ya da yönetici bir yorumu en üste sabitler; aynı anda tek yorum sabit kalır. */
    public function pinComment(Request $request, ReelComment $comment): JsonResponse
    {
        abort_unless($this->canPin($comment->reel, $request->user()), 403);
        abort_if($comment->parent_id !== null, 422);
        $pinned = $comment->pinned_at === null;
        ReelComment::withoutTimestamps(function () use ($comment, $pinned): void {
            ReelComment::query()->where('reel_id', $comment->reel_id)->whereNotNull('pinned_at')->update(['pinned_at' => null]);
            if ($pinned) $comment->forceFill(['pinned_at' => now()])->save();
        });

        return response()->json(['pinned' => $pinned]);
    }

    public function destroyComment(Request $request, ReelComment $comment): JsonResponse
    {
        abort_unless($comment->canBeDeletedBy($request->user()), 403);
        $reel = $comment->reel;
        $comment->remove();

        return response()->json(['count' => $this->total($reel)]);
    }

    private function notify(Reel $reel, ReelComment $comment, ?ReelComment $target, ?User $owner): void
    {
        $user = $comment->user;
        $url = route('reels.index', ['r' => 'reel-'.$reel->id, 'yorum' => 1]);
        $text = $user->displayName().($comment->video_path ? ' videolu yanıt verdi' : ($target ? ' yanıt verdi' : ' yorum yaptı')).($comment->body !== '' ? ': '.Str::limit($comment->body, 100) : '.');
        AdminNotificationService::sendToAdmins('Reels\'e yeni '.($target ? 'yanıt' : 'yorum'), $text, $url, $user->id);
        $recipient = $target?->user ?? $owner;
        // Yöneticiler yukarıdaki bildirimi zaten alır.
        if ($recipient && ! $recipient->is_admin && ! $recipient->is($user)) {
            UserNotificationService::send($recipient, 'replies', $target ? 'Yorumuna yanıt geldi' : 'Reels\'ine yeni yorum', $text, $url);
        }
        if ($comment->body !== '') UserNotificationService::notifyMentions($user, $comment->body, $url);
    }

    private function visibleComments(Reel $reel, ?User $viewer)
    {
        $hidden = fn ($query) => $query->whereHas('user')->when($viewer, fn ($q) => $q
            ->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
            ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')));

        return $hidden($reel->comments()->with('user'))->withCount(['replies' => $hidden]);
    }

    private function html(Reel $reel, iterable $comments, ?User $viewer): string
    {
        $ids = collect($comments)->pluck('id');

        return view('reels._comments', [
            'comments' => $comments,
            'canPin' => $this->canPin($reel, $viewer),
            'reactions' => Reactions::forReelComments($ids),
            'mine' => $viewer ? ReelCommentLike::query()->where('user_id', $viewer->id)->whereIn('reel_comment_id', $ids)->get()->mapWithKeys(fn (ReelCommentLike $like) => [$like->reel_comment_id => Reactions::display($like->emoji)]) : collect(),
        ])->render();
    }

    private function total(Reel $reel): int
    {
        return $reel->comments()->whereHas('user')->count();
    }

    private function canPin(Reel $reel, ?User $user): bool
    {
        return $user !== null && ($user->is_admin || (bool) ReelFeed::owner($reel)?->is($user));
    }

    private function blocked(User $user, User $other): bool
    {
        return $user->blockedUsers()->whereKey($other->id)->exists() || $user->blockedByUsers()->whereKey($other->id)->exists();
    }

    private function ensureVisible(Reel $reel): void
    {
        abort_unless($reel->is_active, 404);
    }
}
