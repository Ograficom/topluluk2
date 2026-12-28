<?php

namespace App\Http\Controllers;

use App\Models\Reel;
use App\Models\ReelComment;
use App\Models\ReelLike;
use App\Services\AdminNotificationService;
use App\Services\CommentSpamFilter;
use App\Services\UserNotificationService;
use App\Support\ReelFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Sosyal medyadan gelen reels'e sitede verilen beğeniler ve yazılan yorumlar. */
class ReelInteractionController extends Controller
{
    private const PER_PAGE = 30;

    public function like(Request $request, Reel $reel): JsonResponse
    {
        $this->ensureVisible($reel);
        $mine = ['reel_id' => $reel->id, 'user_id' => $request->user()->id];
        $liked = ReelLike::query()->where($mine)->delete() === 0;
        if ($liked) ReelLike::query()->createOrFirst($mine);

        return response()->json(['reaction' => $liked ? 'like' : null, 'likes' => $reel->likes()->count()]);
    }

    public function comments(Request $request, Reel $reel): JsonResponse
    {
        $this->ensureVisible($reel);
        $viewer = $request->user();
        $comments = $reel->comments()->with('user')->latest('id')
            ->when($request->integer('once') > 0, fn ($query) => $query->where('id', '<', $request->integer('once')))
            ->when($viewer, fn ($query) => $query->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')))
            ->limit(self::PER_PAGE + 1)->get();

        return response()->json([
            'html' => view('reels._comments', ['comments' => $comments->take(self::PER_PAGE)])->render(),
            'more' => $comments->count() > self::PER_PAGE,
            'count' => $reel->comments()->count(),
        ]);
    }

    public function comment(Request $request, Reel $reel): JsonResponse
    {
        $this->ensureVisible($reel);
        $user = $request->user();
        $owner = ReelFeed::owner($reel);
        if ($owner && ($user->blockedUsers()->whereKey($owner->id)->exists() || $user->blockedByUsers()->whereKey($owner->id)->exists())) {
            throw ValidationException::withMessages(['body' => 'Bu videoya yorum yapamazsın.']);
        }
        $body = trim($request->validate(
            ['body' => ['required', 'string', 'max:1000']],
            ['body.required' => 'Bir yorum yaz.', 'body.max' => 'Yorum en fazla 1000 karakter olabilir.'],
        )['body']);
        if (app(CommentSpamFilter::class)->shouldFlag($user->id, $body)) {
            throw ValidationException::withMessages(['body' => 'Yorumun spam filtresine takıldı.']);
        }

        $comment = $reel->comments()->create(['user_id' => $user->id, 'body' => $body]);
        $comment->setRelation('user', $user);

        $url = route('reels.index', ['r' => 'reel-'.$reel->id, 'yorum' => 1]);
        $text = $user->displayName().' yorum yaptı: '.Str::limit($body, 100);
        AdminNotificationService::sendToAdmins('Reels\'e yeni yorum', $text, $url, $user->id);
        if ($owner && ! $owner->is_admin && ! $owner->is($user)) UserNotificationService::send($owner, 'replies', 'Reels\'ine yeni yorum', $text, $url);
        UserNotificationService::notifyMentions($user, $body, $url);

        return response()->json(['html' => view('reels._comments', ['comments' => [$comment]])->render(), 'count' => $reel->comments()->count()], 201);
    }

    public function destroyComment(Request $request, ReelComment $comment): JsonResponse
    {
        abort_unless($comment->canBeDeletedBy($request->user()), 403);
        $reelId = $comment->reel_id;
        $comment->delete();

        return response()->json(['count' => ReelComment::query()->where('reel_id', $reelId)->count()]);
    }

    private function ensureVisible(Reel $reel): void
    {
        abort_unless($reel->is_active, 404);
    }
}
