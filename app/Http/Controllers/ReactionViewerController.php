<?php
namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostReaction;
use App\Models\Comment;
use App\Models\CommentReaction;
use App\Support\Reactions;
use App\Support\CustomReactions;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReactionViewerController extends Controller
{
    public function index(Request $request, Post $post, ?Comment $comment = null): JsonResponse
    {
        $viewer = $request->user();
        abort_unless($viewer?->isPro(), 403);
        abort_unless($post->is_published && !$post->is_spam && (!$post->published_at || $post->published_at->isPast()),404);
        abort_if($post->is_adult && !$viewer->show_adult_content,404);
        $blocked = $viewer->blockedUsers()->pluck('users.id')->merge($viewer->blockedByUsers()->pluck('users.id'))->unique()->values();
        abort_if($blocked->contains($post->user_id),404);
        if ($post->advertisement_id) {
            $ad = $post->advertisement;
            $visible = $ad && $ad->status === 'approved' && $ad->starts_at?->isPast() && $ad->ends_at?->isFuture()
                && ($ad->billing_type === 'free' || ($ad->payment_status === 'paid' && $ad->spent_amount < $ad->total_budget));
            abort_unless($visible || $viewer->is($post->user),404);
        }
        if ($comment) {
            abort_unless((int)$comment->post_id === (int)$post->id && !$comment->is_spam && !$blocked->contains($comment->user_id),404);
            if ($comment->parent_id) {
                abort_unless(Comment::query()->whereKey($comment->parent_id)->where('post_id',$post->id)->where('is_spam',false)->whereNotIn('user_id',$blocked)->exists(),404);
            }
        }
        if (!$comment && $request->boolean('all')) {
            $query = PostReaction::query()->where('post_id', $post->id)->whereNotIn('user_id', $blocked)->whereHas('user');
            $total = (clone $query)->distinct()->count('user_id');
            $ids = (clone $query)->select('user_id')->distinct()->orderBy('user_id')->simplePaginate(25);
            $users = \App\Models\User::query()->whereIn('id', collect($ids->items())->pluck('user_id'))->orderBy('id')->get();
            return response()->json(['total' => $total, 'users' => $users->map(fn ($user) => [
                'name' => $user->displayName(),
                'url' => route('profiles.show', $user->username ?: $user->id),
                'avatar' => $user->avatarUrl(),
                'frame' => \App\Support\AvatarFrame::colours($user),
            ])->values(), 'more' => $ids->hasMorePages()])->header('Cache-Control', 'private, no-store');
        }
        $data = $request->validate(['emoji'=>['required','string','max:64']]);
        $token = CustomReactions::tokenFor($data['emoji']);
        $query = $comment ? CommentReaction::query()->where('comment_id',$comment->id) : PostReaction::query()->where('post_id',$post->id);
        $catalog = CustomReactions::catalog();
        $aliases = array_values(array_unique(array_filter([$token,$catalog[$token]['legacy'] ?? null],fn($v)=>is_string($v)&&$v!=='')));
        $hasEmoji = Reactions::hasEmojiColumn($comment ? 'comment_reactions' : 'post_reactions');
        $defaults = $comment ? [PostReaction::LIKE] : [PostReaction::LIKE,PostReaction::DISLIKE];
        $types = array_values(array_filter($defaults,fn($type)=>Reactions::display(null,$type)===$token));
        if ($hasEmoji) {
            $query->where(function($q) use($aliases,$types,$comment) {
                $q->whereIn('emoji',$aliases);
                if ($types) $q->orWhere(function($legacy) use($types,$comment) {
                    $legacy->where(fn($e)=>$e->whereNull('emoji')->orWhere('emoji',''));
                    if (!$comment) $legacy->whereIn('type',$types);
                });
            });
        } elseif (!$types) {
            return response()->json(['users'=>[],'more'=>false])->header('Cache-Control','private, no-store');
        } elseif (!$comment) $query->whereIn('type',$types);
        $rows = $query->whereNotIn('user_id',$blocked)->whereHas('user')->with('user')->orderByDesc('id')->simplePaginate(25);
        return response()->json([
            'users'=>collect($rows->items())->map(fn($row)=>[
                'name'=>$row->user->displayName(),
                'url'=>route('profiles.show',$row->user->username ?: $row->user->id),
                'avatar'=>$row->user->avatarUrl(),
                'frame'=>\App\Support\AvatarFrame::colours($row->user),
            ])->values(),
            'more'=>$rows->hasMorePages(),
        ])->header('Cache-Control','private, no-store');
    }
}
