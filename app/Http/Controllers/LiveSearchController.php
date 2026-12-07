<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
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
        // Escape SQL LIKE wildcards; search literal text only.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $members = User::query()
            ->where(function (Builder $query) use ($pattern): void {
                foreach (['username', 'full_name', 'name'] as $field) {
                    $query->orWhere(fn (Builder $q) => $q
                        ->where($field, 'not like', '%@%')
                        ->whereRaw("$field LIKE ? ESCAPE '!'", [$pattern]));
                }
            })
            ->when($viewer, fn (Builder $q) => $q
                ->whereNotIn('id', $viewer->blockedUsers()->select('users.id'))
                ->whereNotIn('id', $viewer->blockedByUsers()->select('users.id')))
            ->orderBy('id')->limit(4)
            ->get(['id', 'username', 'full_name', 'name', 'avatar_path']);
        $channels = Channel::query()->active()
            ->where(fn (Builder $q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$pattern]))
            ->orderBy('name')->limit(4)->get(['id', 'name', 'slug', 'image_path']);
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
