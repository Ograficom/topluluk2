<?php

namespace App\Http\Controllers;

use App\Models\BookmarkFolder;
use App\Models\Post;
use App\Models\Reel;
use App\Models\User;
use App\Support\ReelFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookmarkFolderController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate(['name' => ['required', 'string', 'max:60']]);
        $name = trim(preg_replace('/\s+/u', ' ', $validated['name']) ?? '');
        abort_if($name === '', 422);
        if (! BookmarkFolder::canCreate($user)) {
            return $this->respond($request, 'En fazla '.BookmarkFolder::MAX_PER_USER.' klasör oluşturabilirsin. PRO üyelikle sınırsız klasör oluşturabilirsin.', null, 422);
        }

        $folder = $user->bookmarkFolders()->create([
            'name' => $name,
            'slug' => BookmarkFolder::uniqueSlugFor($user, $name),
            'position' => ((int) $user->bookmarkFolders()->max('position')) + 1,
        ]);

        return $this->respond($request, '"'.$folder->name.'" klasörü oluşturuldu.', $folder, 201,
            route('favorites.index', ['klasor' => $folder->slug]));
    }

    public function update(Request $request, BookmarkFolder $folder): JsonResponse|RedirectResponse
    {
        abort_unless((int) $folder->user_id === (int) $request->user()->id, 404);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:60'],
            'is_public' => ['sometimes', 'boolean'],
        ]);
        if (array_key_exists('name', $validated)) {
            $name = trim(preg_replace('/\s+/u', ' ', $validated['name']) ?? '');
            if ($name !== '' && $name !== $folder->name) {
                $folder->name = $name;
                $folder->slug = BookmarkFolder::uniqueSlugFor($request->user(), $name, $folder->id);
            }
        }
        if (array_key_exists('is_public', $validated)) $folder->is_public = $request->boolean('is_public');
        $folder->save();

        return $this->respond($request, 'Klasör güncellendi.', $folder, 200,
            route('favorites.index', ['klasor' => $folder->slug]));
    }

    public function destroy(Request $request, BookmarkFolder $folder): JsonResponse|RedirectResponse
    {
        abort_unless((int) $folder->user_id === (int) $request->user()->id, 404);
        // Klasör silinince içindeki yazılar favorilerde kalır, klasörsüz olur (nullOnDelete).
        $folder->delete();

        return $this->respond($request, 'Klasör silindi; içindeki yazılar favorilerinde duruyor.', null, 200, route('favorites.index'));
    }

    /** Favorideki yazıyı bir klasöre taşı (folder boşsa klasörden çıkar). Favoride değilse önce eklenir. */
    public function move(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($post->isLive(), 404);
        $validated = $request->validate(['folder' => ['nullable', 'integer']]);
        $folder = filled($validated['folder'] ?? null) ? $user->bookmarkFolders()->findOrFail((int) $validated['folder']) : null;

        DB::transaction(function () use ($user, $post, $folder): void {
            $user->bookmarks()->syncWithoutDetaching([$post->id]);
            $user->bookmarks()->updateExistingPivot($post->id, ['bookmark_folder_id' => $folder?->id]);
        });

        return $this->respond($request, $folder ? 'Yazı "'.$folder->name.'" klasörüne taşındı.' : 'Yazı klasörden çıkarıldı.', $folder, 200);
    }

    /** Kaydedilen reels videosunu klasöre taşı; kayıtlı değilse önce kaydedilir. */
    public function moveReel(Request $request, Reel $reel): JsonResponse|RedirectResponse
    {
        abort_unless(ReelFeed::folderable() && $reel->is_active, 404);
        $user = $request->user();
        $validated = $request->validate(['folder' => ['nullable', 'integer']]);
        $folder = filled($validated['folder'] ?? null) ? $user->bookmarkFolders()->findOrFail((int) $validated['folder']) : null;
        $reel->savedBy()->syncWithoutDetaching([$user->id]);
        $reel->savedBy()->updateExistingPivot($user->id, ['bookmark_folder_id' => $folder?->id]);

        return $this->respond($request, $folder ? 'Video "'.$folder->name.'" klasörüne taşındı.' : 'Video klasörden çıkarıldı.', $folder);
    }

    /** Yer imi simgesinden açılan menü: üyenin klasörleri ve yazının (ya da reels'in) şu anki klasörü. */
    public function choices(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate(['post' => ['nullable', 'integer'], 'reel' => ['nullable', 'integer']]);
        $current = match (true) {
            filled($validated['post'] ?? null) => DB::table('post_bookmarks')->where('user_id', $user->id)->where('post_id', $validated['post'])->value('bookmark_folder_id'),
            filled($validated['reel'] ?? null) && ReelFeed::folderable() => DB::table('reel_bookmarks')->where('user_id', $user->id)->where('reel_id', $validated['reel'])->value('bookmark_folder_id'),
            default => null,
        };

        return response()->json([
            'folders' => $user->bookmarkFolders()->get(['id', 'name', 'is_public'])->map(fn (BookmarkFolder $folder) => $folder->only(['id', 'name', 'is_public']))->all(),
            'current' => $current === null ? null : (int) $current,
            'can_create' => BookmarkFolder::canCreate($user),
        ]);
    }

    /** Herkese açık klasör sayfası. */
    public function show(Request $request, string $identifier, string $folder, CommunityController $community): View
    {
        $owner = User::query()->where('username', $identifier)->first()
            ?? (ctype_digit($identifier) ? User::query()->find($identifier) : null);
        abort_unless($owner, 404);
        $record = $owner->bookmarkFolders()->where('slug', $folder)->firstOrFail();
        $viewer = $request->user();
        abort_unless($record->is_public || $viewer?->is($owner), 404);
        if ($viewer && $viewer->isNot($owner)) {
            abort_if($viewer->blockedUsers()->whereKey($owner->id)->exists() || $viewer->blockedByUsers()->whereKey($owner->id)->exists(), 404);
        }

        $posts = $community->feedPostQuery($viewer)
            ->whereIn('posts.id', fn ($query) => $query->select('post_id')->from('post_bookmarks')
                ->where('user_id', $owner->id)->where('bookmark_folder_id', $record->id))
            ->latest('published_at')->paginate(10)->withQueryString();
        $community->primeViewerReactions($posts);

        return view('posts.bookmark-folder', ['folder' => $record, 'owner' => $owner, 'posts' => $posts, 'savedReels' => $posts->onFirstPage() ? ReelFeed::saved($owner, $record->id) : collect()]);
    }

    private function respond(Request $request, string $message, ?BookmarkFolder $folder, int $status = 200, ?string $redirect = null): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_filter([
                'message' => $message,
                'folder' => $folder ? ['id' => $folder->id, 'name' => $folder->name, 'slug' => $folder->slug, 'is_public' => $folder->is_public] : null,
                'redirect' => $redirect,
            ], fn ($value) => $value !== null), $status);
        }
        if ($status >= 400) return back()->withErrors(['folder' => $message]);

        return ($redirect ? redirect()->to($redirect) : back())->with('status', $message);
    }
}
