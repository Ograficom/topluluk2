<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

/** Yazarın öne çıkardığı yorum ("en iyi yanıt"): yazının sahibi bir üst düzey yorumu en üste sabitler ya da kaldırır. */
class CommentPinController extends Controller
{
    public function __invoke(Request $request, Post $post, Comment $comment)
    {
        abort_unless(\App\Support\SchemaFeatures::has('posts', 'pinned_comment_id'), 404);
        abort_unless((int) $request->user()->id === (int) $post->user_id, 403);
        abort_unless((int) $comment->post_id === (int) $post->id && blank($comment->parent_id), 404);
        abort_if((bool) ($comment->is_spam ?? false), 422);

        $pinned = (int) $post->pinned_comment_id !== (int) $comment->id;
        Post::withoutTimestamps(fn () => $post->forceFill(['pinned_comment_id' => $pinned ? $comment->id : null])->saveQuietly());

        $message = $pinned ? 'Yorum öne çıkarıldı.' : 'Yorum artık öne çıkarılmıyor.';
        if ($request->expectsJson()) {
            return response()->json(['pinned' => $pinned, 'message' => $message])->header('Cache-Control', 'no-store');
        }

        return redirect()->to(route('posts.show', $post).'#comment-'.$comment->id)->with('status', $message);
    }
}
