<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\PostCollaboration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PostCollaborationController extends Controller
{
    public function suggestions(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:60']]);
        $viewer = $request->user();
        $term = trim($data['q'] ?? '');
        $pattern = \App\Support\SearchDirectory::pattern($term);
        $users = \App\Models\User::query()
            ->where('id', '<>', $viewer->id)
            ->whereNotNull('email_verified_at')
            ->whereNotNull('username')->where('username', '<>', '')
            ->where('username', 'not like', '%@%')
            ->whereNotIn('id', $viewer->blockedUsers()->select('users.id'))
            ->whereNotIn('id', $viewer->blockedByUsers()->select('users.id'))
            ->when($term !== '', fn ($q) => $q->where(function ($q) use ($pattern) {
                foreach (['username', 'full_name', 'name'] as $column) {
                    $q->orWhere(fn ($field) => $field->where($column, 'not like', '%@%')->whereRaw("$column LIKE ? ESCAPE '!'", [$pattern]));
                }
            }))
            ->orderByDesc('id')->limit(8)->get(['id', 'username', 'name', 'full_name', 'avatar_path']);
        return response()->json($users->map(fn ($user) => [
            'username' => $user->username,
            'name' => $user->displayName(),
            'avatar' => $user->avatarUrl(),
        ])->values())->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $posts = Post::query()->published()->whereNull('advertisement_id')->whereNull('quoted_post_id')
            ->whereHas('collaborators', fn ($q) => $q->where('users.id', $request->user()->id))
            ->whereNotIn('user_id', $request->user()->blockedUsers()->select('users.id'))
            ->whereNotIn('user_id', $request->user()->blockedByUsers()->select('users.id'))
            ->with(['user', 'collaborators' => fn ($q) => $q->where('users.id', $request->user()->id)])
            ->latest('posts.id')->paginate(15);
        return view('posts.collaborations', compact('posts'));
    }

    public function invite(Request $request, Post $post, PostCollaboration $service)
    {
        abort_unless($request->user()->id === (int) $post->user_id, 403);
        $data = $request->validate(['collaborators' => ['required', 'string', 'max:300']]);
        $users = $service->resolve($request->user(), $data['collaborators']);
        $ids = DB::transaction(function () use ($post, $request, $service, $users) {
            $locked = Post::query()->lockForUpdate()->findOrFail($post->id);
            return $service->attach($locked, $request->user(), $users);
        });
        $service->notify($post, $ids);
        return back()->with('status', 'Ortak yazar daveti gönderildi.');
    }

    public function respond(Request $request, Post $post)
    {
        $data = $request->validate(['decision' => ['required', 'in:accept,decline,leave']]);
        $user = $request->user();
        DB::transaction(function () use ($post, $data, $user): void {
            $locked = Post::query()->lockForUpdate()->findOrFail($post->id);
            $invitation = $locked->collaborators()->where('users.id', $user->id)->first();
            abort_unless($invitation, 403);
            if ($data['decision'] === 'accept') {
                abort_unless(PostCollaboration::eligible($locked) && $locked->user && !$locked->user->trashed()
                    && !PostCollaboration::blocked($locked->user, $user), 403);
                if (!$invitation->pivot->accepted_at) $locked->collaborators()->updateExistingPivot($user->id, ['accepted_at' => now()]);
            } else {
                $locked->collaborators()->detach($user->id);
            }
        });
        return back()->with('status', $data['decision'] === 'accept' ? 'Ortak yazarlığı kabul ettin.' : 'Ortak yazarlık kaldırıldı.');
    }

    public function remove(Request $request, Post $post, int $collaborator)
    {
        abort_unless($request->user()->id === (int) $post->user_id, 403);
        DB::transaction(function () use ($post, $collaborator): void {
            Post::query()->lockForUpdate()->findOrFail($post->id)->collaborators()->detach($collaborator);
        });
        return back()->with('status', 'Ortak yazar kaldırıldı.');
    }
}
