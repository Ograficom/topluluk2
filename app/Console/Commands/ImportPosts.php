<?php

namespace App\Console\Commands;

use App\Http\Controllers\PostController;
use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Hazır yazıları normal yayınlama akışından geçirir; aynı dosya yeniden çalıştırılırsa eklenmiş yazıları atlar. */
class ImportPosts extends Command
{
    protected $signature = 'posts:import {file : database/content altındaki dosya adı}
        {--user=ografi-ai : Yazıların sahibi}
        {--now=0 : Hemen yayınlanacak yazı sayısı}
        {--per-day=5 : Kalan yazılardan günde kaç tane yayınlanacağı}
        {--dry-run : Hiçbir şey kaydetmeden planı göster}';

    protected $description = 'Hazır yazıları görsel, etiket, kategori ve SEO bilgileriyle ekler';

    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    public function handle(PostController $posts): int
    {
        $path = database_path('content/'.basename((string) $this->argument('file')));
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data['posts'] ?? null)) {
            $this->error('Yazı dosyası okunamadı: '.$path);
            return self::FAILURE;
        }
        $user = User::query()->where('username', ltrim((string) $this->option('user'), '@'))->first();
        if (! $user) {
            $this->error('Kullanıcı bulunamadı: '.$this->option('user'));
            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        if (! $dry && $user->timezone === 'UTC') $this->useTurkeyTime($user);
        $timezone = $user->timezone && $user->timezone !== 'UTC' ? $user->timezone : 'Europe/Istanbul';
        $immediate = max(0, (int) $this->option('now'));
        $slots = $this->slots(max(1, min(24, (int) $this->option('per-day'))));
        $last = Post::query()->where('user_id', $user->id)->where('is_published', true)->where('published_at', '>', now())->max('published_at');
        $cursor = ($last ? Carbon::parse($last, config('app.timezone')) : now()->addMinutes(10))->setTimezone($timezone);
        auth()->setUser($user);
        $added = $skipped = $failed = 0;

        foreach ($data['posts'] as $item) {
            $title = (string) ($item['title'] ?? '');
            if (Post::query()->where('user_id', $user->id)->where('title', $title)->exists()) {
                $this->line('Atlandı (zaten var): '.$title);
                $skipped++;
                continue;
            }

            $at = $immediate > 0 ? null : $this->nextSlot($cursor, $slots);
            $when = $at ? $at->format('d.m.Y H:i') : 'hemen';
            if ($dry) {
                $this->line("{$when} | {$item['channel']} | {$title}");
                $added++;
                $at ? $cursor = $at : $immediate--;
                continue;
            }

            $file = null;
            try {
                $file = $this->download((string) $item['image_url']);
                $request = $this->request($user, $item, $file, $at);
                $posts->publishPost($request);
                $this->info("Eklendi ({$when}): {$title}");
                $added++;
                $at ? $cursor = $at : $immediate--;
            } catch (ValidationException $exception) {
                $this->error($title.' — '.implode(' ', $exception->validator->errors()->all()));
                $failed++;
            } catch (\Throwable $exception) {
                report($exception);
                $this->error($title.' — '.$exception->getMessage());
                $failed++;
            } finally {
                if ($file && is_file($file)) @unlink($file);
            }
        }

        // Yeni kategoriler yazılarla birlikte açıldığı için avatarlar en sonda eklenir.
        if (! $dry) {
            $this->channelImages($data['channels'] ?? []);
            if (filled($data['avatar'] ?? null)) $this->userImage($user, (string) $data['avatar']);
        }

        $this->newLine();
        $this->info("Eklenen: {$added}, atlanan: {$skipped}, hatalı: {$failed}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** Avatarı olmayan kategorilere depodaki görseli ekler; yöneticinin yüklediği avatara dokunmaz. */
    private function channelImages(array $images): void
    {
        foreach ($images as $slug => $file) {
            $channel = Channel::query()->where('slug', $slug)->first();
            $source = database_path('content/channels/'.basename((string) $file));
            if (! $channel || filled($channel->image_path) || ! is_file($source)) {
                $this->line('Kategori avatarı atlandı: '.$slug);
                continue;
            }
            $path = 'channels/'.$slug.'-logo-'.Str::lower(Str::random(12)).'.'.pathinfo($source, PATHINFO_EXTENSION);
            if (Storage::disk('public')->put($path, (string) file_get_contents($source))) {
                $channel->update(['image_path' => $path]);
                $this->info('Kategori avatarı eklendi: '.$channel->name);
            }
        }
    }

    /** Saat dilimi seçilmemiş hesap UTC'de kalır; bekleyen yazılar aynı saatte ama Türkiye saatiyle yayınlansın. */
    private function useTurkeyTime(User $user): void
    {
        $pending = Post::query()->where('user_id', $user->id)->where('publication_announcement_pending', true)
            ->where('published_at', '>', now())->orderBy('published_at')->get();
        foreach ($pending as $post) {
            $at = Carbon::parse($post->published_at->format('Y-m-d H:i:s'), 'Europe/Istanbul')->utc();
            $post->forceFill(['published_at' => $at])->saveQuietly();
            $this->line('Saati düzeltildi ('.$at->copy()->setTimezone('Europe/Istanbul')->format('d.m.Y H:i').'): '.$post->title);
        }
        $user->forceFill(['timezone' => 'Europe/Istanbul'])->save();
    }

    /** Profil fotoğrafı olmayan hesaba depodaki avatarı ekler; sonradan yüklenen fotoğrafa dokunmaz. */
    private function userImage(User $user, string $file): void
    {
        $source = database_path('content/avatars/'.basename($file));
        if (filled($user->avatar_path) || ! is_file($source)) {
            $this->line('Profil avatarı atlandı: '.$user->username);

            return;
        }
        $path = 'avatars/'.Str::uuid().'.'.pathinfo($source, PATHINFO_EXTENSION);
        if (Storage::disk('public')->put($path, (string) file_get_contents($source))) {
            $user->forceFill(['avatar_path' => $path])->save();
            $this->info('Profil avatarı eklendi: '.$user->username);
        }
    }

    private function request(User $user, array $item, string $file, ?Carbon $at): Request
    {
        $channel = Channel::query()->where('name', $item['channel'])->first()
            ?? Channel::query()->firstOrCreate(
                ['slug' => Str::slug($item['channel'])],
                ['name' => $item['channel'], 'description' => $item['channel_description'] ?? null, 'is_active' => true]
            );

        $blocks = [];
        foreach ($item['body'] as $index => $part) {
            $blocks[] = is_array($part)
                ? ['type' => 'header', 'data' => ['text' => e($part['h']), 'level' => 2]]
                : ['type' => 'paragraph', 'data' => ['text' => e($part)]];
            if ($index === 0) {
                $blocks[] = ['type' => 'postImage', 'data' => [
                    'uploadIndex' => 0, 'isAdult' => false, 'filename' => $item['image_name'],
                    'alt' => $item['image_alt'], 'caption' => $item['image_caption'] ?? '',
                ]];
            }
        }

        $mime = (string) (@getimagesize($file)['mime'] ?? '');
        $upload = new UploadedFile($file, $item['image_name'].'.'.(Str::after($mime, 'image/') ?: 'jpg'), $mime, null, true);
        $request = Request::create('/posts', 'POST', [
            'title' => $item['title'],
            'channel_id' => $channel->id,
            'excerpt' => Str::limit((string) $item['body'][0], 490, '…', true),
            'meta_description' => $item['meta_description'],
            'content_source' => implode("\n", $item['sources']),
            'body' => json_encode(['blocks' => $blocks], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'tags' => implode(', ', $item['tags']),
            'ai_content_disclosure' => '1',
            'publish_mode' => $at ? 'schedule' : 'now',
            'publish_at' => $at?->copy()->setTimezone($user->timezone ?: config('app.timezone'))->format('Y-m-d\TH:i'),
        ], [], ['media' => [$upload]]);
        $request->setUserResolver(fn () => $user);
        $request->setLaravelSession(app('session.store'));

        return $request;
    }

    private function download(string $url): string
    {
        if (! str_starts_with($url, 'https://')) throw new \RuntimeException('Görsel bağlantısı geçersiz.');
        $response = Http::connectTimeout(10)->timeout(60)->get($url);
        if (! $response->successful()) throw new \RuntimeException('Görsel indirilemedi (HTTP '.$response->status().'). Bağlantının süresi dolmuş olabilir.');
        $body = $response->body();
        if (strlen($body) > self::MAX_IMAGE_BYTES || ! @getimagesizefromstring($body)) throw new \RuntimeException('Görsel okunamadı veya 5 MB sınırını aşıyor.');
        $file = tempnam(sys_get_temp_dir(), 'ografi-yazi-');
        file_put_contents($file, $body);

        return $file;
    }

    /** Günün 09:00–21:00 arasına eşit dağıtılmış yayın dakikaları. @return list<int> */
    private function slots(int $perDay): array
    {
        return array_map(fn (int $i) => (int) round(540 + ($perDay === 1 ? 0 : $i * 720 / ($perDay - 1))), range(0, $perDay - 1));
    }

    private function nextSlot(Carbon $after, array $slots): Carbon
    {
        for ($day = $after->copy()->startOfDay(); ; $day->addDay()) {
            foreach ($slots as $minute) {
                $slot = $day->copy()->setTime(intdiv($minute, 60), $minute % 60);
                if ($slot->gt($after)) return $slot;
            }
        }
    }
}
