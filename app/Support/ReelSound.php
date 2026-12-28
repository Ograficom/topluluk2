<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reels sesleri. Siteye yüklenen her videonun sesi bir "özgün ses"tir; başka üyeler onu kendi videosunda kullanabilir.
 * Kullanan video asıl videonun dosyasını ses olarak çalar (posts.sound_post_id), kendi sesi duyulmaz.
 * YouTube, Instagram gibi yerlerden gelen videoların sesi alınamaz.
 */
final class ReelSound
{
    public static function enabled(): bool
    {
        return SchemaFeatures::has('posts', 'sound_post_id');
    }

    /** Sesi çalınabilen asıl videolar: herkese açık, yayında, 18+ ve PRO'ya özel olmayan yüklenmiş videolar. */
    public static function sources(): Builder
    {
        return Post::query()->published()->where('posts.audience', 'public')->whereNull('posts.advertisement_id')->whereNull('posts.sound_post_id')
            ->whereNotNull('posts.video_path')->where('posts.video_path', '<>', '')->where('posts.is_adult', false)
            ->when(SchemaFeatures::has('posts', 'is_pro_only'), fn (Builder $query) => $query->where('posts.is_pro_only', false));
    }

    public static function name(Post $source): string
    {
        return 'Özgün ses · '.($source->user?->displayName() ?? 'Ografi üyesi');
    }

    public static function url(Post $source): string
    {
        return asset('storage/'.$source->video_path);
    }

    /** Bu üye bu sesi yeni bir videoda kullanabilir mi? */
    public static function usableBy(Post $source, ?User $viewer): bool
    {
        if (! $source->allow_sound_reuse) return false;

        return ! $viewer || ! ($viewer->blockedUsers()->whereKey($source->user_id)->exists() || $viewer->blockedByUsers()->whereKey($source->user_id)->exists());
    }

    /**
     * Akıştaki yazıların sesleri. replaced: başka videonun sesi çalınır; url boşsa o ses kaldırılmıştır ve video sessiz kalır.
     *
     * @return Collection<int,array{name:string,page:?string,reusable:bool,replaced:bool,url:?string}>
     */
    public static function forPosts(Collection $posts): Collection
    {
        if (! self::enabled()) return collect();
        $posts = $posts->filter(fn (Post $post) => filled($post->video_path));
        $ids = $posts->map(fn (Post $post) => $post->sound_post_id ?: $post->id)->unique();
        $sources = $ids->isEmpty() ? collect() : self::sources()->with('user')->whereKey($ids)->get()->keyBy('id');

        return $posts->mapWithKeys(function (Post $post) use ($sources): array {
            $replaced = (bool) $post->sound_post_id;
            $source = $sources->get($post->sound_post_id ?: $post->id);

            return [$post->id => [
                'name' => $source ? self::name($source) : ($replaced ? 'Ses kaldırıldı' : self::name($post)),
                'page' => $source ? route('reels.sound', $source->id) : null,
                'reusable' => (bool) $source?->allow_sound_reuse,
                'replaced' => $replaced,
                'url' => $replaced && $source ? self::url($source) : null,
            ]];
        });
    }
}
