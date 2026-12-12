<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\PostPollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PostPollController extends Controller
{
    public function vote(Request $request, Post $post, PostPollService $polls): JsonResponse|RedirectResponse
    {
        abort_unless($post->isLive() && $post->has_poll, 404);
        abort_if($post->is_adult && ! $request->user()->show_adult_content, 404);
        abort_if($request->user()->blockedUsers()->whereKey($post->user_id)->exists()
            || $request->user()->blockedByUsers()->whereKey($post->user_id)->exists(), 404);

        $validated = $request->validate(['option' => ['required', 'integer']]);
        $poll = $post->poll()->firstOrFail();
        $polls->vote($poll, $request->user(), (int) $validated['option']);

        if ($request->expectsJson()) {
            $post->unsetRelation('poll');

            return response()->json([
                'voted' => true,
                'html' => view('posts._poll', ['post' => $post])->render(),
            ])->header('Cache-Control', 'no-store');
        }

        return back()->with('status', 'Oyun kaydedildi.');
    }
}
