<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\ReelSound;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Bir sesin sayfası: o sesi kullanan videolar ve "Bu sesi kullan" formu. */
class ReelSoundController extends Controller
{
    public function show(Request $request, int $sound): View|RedirectResponse
    {
        $source = $this->source($sound);
        $viewer = $request->user();
        $videos = Post::query()->published()->whereNull('posts.advertisement_id')->whereNotNull('posts.video_path')
            ->where(fn ($query) => $query->whereKey($source->id)->orWhere('posts.sound_post_id', $source->id))
            ->when(! $viewer?->show_adult_content, fn ($query) => $query->where('posts.is_adult', false))
            ->when($viewer, fn ($query) => $query->whereNotIn('posts.user_id', $viewer->blockedUsers()->select('users.id'))->whereNotIn('posts.user_id', $viewer->blockedByUsers()->select('users.id')))
            ->with('user')->orderByRaw('CASE WHEN posts.id = ? THEN 0 ELSE 1 END', [$source->id])->latest('published_at')->latest('id')->paginate(24);

        return view('reels.ses', ['source' => $source, 'videos' => $videos, 'usable' => ReelSound::usableBy($source, $viewer)]);
    }

    public function store(Request $request, int $sound): RedirectResponse|JsonResponse
    {
        $source = $this->source($sound);
        abort_unless(ReelSound::usableBy($source, $request->user()), 403);
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'video_file' => ['required', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska', 'max:102400'],
        ], [
            'title.required' => 'Videon için bir başlık yaz.',
            'video_file.required' => 'Bir video seç.',
            'video_file.uploaded' => 'Video yüklenemedi. Dosya sunucunun yükleme sınırından büyük olabilir.',
            'video_file.mimetypes' => 'Video MP4, WEBM, MOV veya MKV biçiminde olmalıdır.',
            'video_file.max' => 'Video en fazla 100 MB olabilir.',
        ]);

        // Yazı, normal paylaşımla aynı yoldan yayınlanır (spam denetimi, bildirimler, puanlar aynı kalır).
        $post = new Request(['title' => $request->string('title')->trim()->toString(), 'excerpt' => $request->string('title')->trim()->toString(), 'body' => '{"blocks":[]}', 'audience' => 'public'], files: ['video_file' => $request->file('video_file')], server: $request->server->all());
        $post->setMethod('POST');
        $post->setUserResolver($request->getUserResolver());
        $post->setRouteResolver($request->getRouteResolver());
        $post->setLaravelSession($request->session());
        $post->attributes->set('reel_sound_id', $source->id);
        app(PostController::class)->publishPost($post);

        $new = Post::query()->where('user_id', $request->user()->id)->where('sound_post_id', $source->id)->latest('id')->firstOrFail();
        $target = $new->is_published && ! $new->is_spam ? route('reels.index', ['r' => 'post-'.$new->id]) : route('posts.show', $new);

        return $request->expectsJson() ? response()->json(['redirect' => $target], 201) : redirect($target);
    }

    /** Videonun sahibi, sesinin yeni videolarda kullanılmasını açıp kapatır. Önceden paylaşılmış videolar etkilenmez. */
    public function permission(Request $request, int $sound): RedirectResponse
    {
        $source = $this->source($sound);
        abort_unless((int) $source->user_id === (int) $request->user()->id || $request->user()->is_admin, 403);
        $allow = $request->boolean('allow');
        DB::table('posts')->where('id', $source->id)->update(['allow_sound_reuse' => $allow]);

        return back()->with('status', $allow ? 'Sesini artık herkes kullanabilir.' : 'Sesin yeni videolarda kullanılamaz.');
    }

    private function source(int $id): Post
    {
        abort_unless(ReelSound::enabled(), 404);

        return ReelSound::sources()->with('user')->findOrFail($id);
    }
}
