<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LiveSearchController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:100']]);
        $term = trim($data['q']);
        abort_if(mb_strlen($term) < 3, 422);
        $viewer = $request->user();
        $pattern = \App\Support\SearchDirectory::pattern($term);
        $members = \App\Support\SearchDirectory::members($term, $viewer)->limit(4)->get();
        $channels = \App\Support\SearchDirectory::channels($term)->limit(4)->get();
        $posts = Post::query()->published()->whereNull('advertisement_id')
            ->when(! $viewer?->show_adult_content, fn (Builder $q) => $q->where('is_adult', false))
            ->when($viewer, fn (Builder $q) => $q
                ->whereNotIn('user_id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('user_id', $viewer->blockedByUsers()->select('users.id')))
            ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
            ->with('channel:id,name,slug')
            ->orderByDesc('published_at')->orderByDesc('id')->limit(5)
            ->get(['id', 'slug', 'title', 'channel_id']);
        return response()->view('redesign.search._live-results', compact('members', 'channels', 'posts', 'term'))
            ->header('Cache-Control', 'private, no-store');
    }
}
