<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Yazar araçları (2026-12-13): editörde iç bağlantı önerisi ve düzenleme geçmişinde sürüm karşılaştırması. */
class PostToolsController extends Controller
{
    public function linkSuggestions(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $term = trim($data['q']);
        $posts = Post::query()->published()->whereNull('advertisement_id')
            ->where('posts.audience', 'public')->where('posts.is_adult', false)
            ->tap(fn (Builder $query) => \App\Support\SearchDirectory::matchPosts($query, $term))
            ->orderByDesc('published_at')->orderByDesc('id')->limit(6)
            ->get(['id', 'slug', 'title', 'published_at']);

        return response()->json($posts->map(fn (Post $post) => [
            'title' => $post->title,
            'url' => route('posts.show', $post),
            'date' => $post->published_at?->toDateString(),
        ])->values())->header('Cache-Control', 'private, no-store');
    }

    public function revision(Request $request, Post $post, int $revision): JsonResponse
    {
        abort_unless($post->canEdit($request->user()), 403);
        abort_unless(\App\Support\SchemaFeatures::has('post_edit_histories', 'previous_text'), 404);
        $entry = DB::table('post_edit_histories')->where('post_id', $post->id)->where('id', $revision)
            ->first(['id', 'editor_name', 'edited_at', 'previous_title', 'previous_text', 'current_text']);
        abort_unless($entry && $entry->previous_text !== null, 404);

        // Sonraki kayıt varsa "yeni" metin o kaydın öncesidir; yoksa kaydın anındaki metin.
        $current = $entry->current_text ?? \App\Support\PostRevisionText::fromBody($post->body);
        $currentTitle = DB::table('post_edit_histories')->where('post_id', $post->id)->where('id', '>', $entry->id)
            ->whereNotNull('previous_title')->orderBy('id')->value('previous_title') ?? $post->title;

        return response()->json([
            'editor' => $entry->editor_name,
            'date' => \Illuminate\Support\Carbon::parse($entry->edited_at)->toIso8601String(),
            'before' => ['title' => (string) $entry->previous_title, 'text' => (string) $entry->previous_text],
            'after' => ['title' => (string) $currentTitle, 'text' => (string) $current],
        ])->header('Cache-Control', 'private, no-store');
    }
}
