<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\SitemapService;
use App\Services\ExternalRssReader;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('admin-notifications:sync-all')
    ->everyMinute()
    ->name('admin-pending-notifications-sync')
    ->withoutOverlapping();

Schedule::call(fn () => app(SitemapService::class)->rebuild())
    ->everyFifteenMinutes()
    ->name('sitemap-rebuild')
    ->withoutOverlapping();

Schedule::command('rss:fetch')
    ->everyFiveMinutes()
    ->name('external-rss-fetch')
    ->withoutOverlapping(60)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/rss-schedule.log'))
    ->onFailure(fn () => logger()->warning('RSS scheduled refresh failed; see rss-schedule.log.'));

// Reels: bağlı sosyal medya kanallarındaki yeni videolar (Yönetim > Reels).
Schedule::command('reels:fetch')
    ->everyFifteenMinutes()
    ->name('reels-fetch')
    ->withoutOverlapping(30)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/reels-schedule.log'));

// Koleksiyon: biten ayın yazar ve yorumcu rozetleri (bir kez), yıl rozetleri ve seriler.
Schedule::command('koleksiyon:dagit')
    ->dailyAt('00:20')
    ->timezone('Europe/Istanbul')
    ->name('koleksiyon-dagit')
    ->withoutOverlapping();

Artisan::command('seo:sitemap-check', function () {
    $settings = \App\Models\SitemapSetting::current();
    $published = \App\Models\Post::query()->published();
    $eligible = (clone $published)->where('posts.audience', 'public')->whereNull('advertisement_id')->where('is_adult', false)->whereNotNull('slug');
    $this->table(['Kontrol', 'Sonuç'], [
        ['Yayımlanmış gönderi', (clone $published)->count()],
        ['Herkese açık, reklamsız, yetişkin olmayan, slug bulunan gönderi', $eligible->count()],
        ['Sitemap etkin', $settings->enabled ? 'Evet' : 'Hayır'],
        ['Sitemap gönderileri içeriyor', in_array('posts', $settings->include ?? [], true) ? 'Evet' : 'Hayır'],
        ['Sitemap adresi', route('sitemap')],
    ]);
    $result = app(SitemapService::class)->rebuild();
    $this->info('Sitemap toplam URL: '.$result['url_count']);
})->purpose('Check public post eligibility and regenerate sitemap');


// Submit changed sitemap contents without requesting unsupported article indexing.
Schedule::command('seo:google-sync')
    ->hourly()
    ->when(fn () => is_readable(storage_path('app/private/google-search-console.json')))
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/search-console-sync.log'));

// Read Google's recorded index status daily; this does not request indexing.
Schedule::command('seo:google-sync --inspect')
    ->dailyAt('04:30')
    ->timezone('Europe/Istanbul')
    ->when(fn () => is_readable(storage_path('app/private/google-search-console.json')))
    ->withoutOverlapping(60)
    ->appendOutputTo(storage_path('logs/search-console-inspection.log'));

Schedule::command('seo:pagespeed')
    ->dailyAt('08:00')
    ->timezone('Europe/Istanbul')
    ->when(fn () => filled(config('services.pagespeed.key')))
    ->name('pagespeed-daily')
    ->withoutOverlapping(15)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/pagespeed.log'));

Schedule::command('google-drive:backup')
    ->dailyAt('02:00')
    ->timezone('Europe/Istanbul')
    ->when(fn () => config('google-drive.enabled') && config('google-drive.backup_enabled'))
    ->name('google-drive-daily-encrypted-backup')
    ->withoutOverlapping()
    ->onFailure(fn () => logger()->error('Google Drive daily backup failed.'));

Schedule::command('google-drive:prune --execute')
    ->dailyAt('02:30')
    ->timezone('Europe/Istanbul')
    ->when(fn () => config('google-drive.enabled') && config('google-drive.backup_enabled') && config('google-drive.prune_enabled'))
    ->name('google-drive-backup-retention-cleanup')
    ->withoutOverlapping();

Schedule::command('google-drive:system-backup')
    ->dailyAt('03:00')
    ->timezone('Europe/Istanbul')
    ->when(fn () => config('google-drive.enabled') && config('google-drive.system_backup_enabled'))
    ->name('google-drive-system-backup')
    ->withoutOverlapping(1440)
    ->runInBackground()
    ->onFailure(fn () => logger()->error('Google Drive daily system backup failed.'));


// Zamanlanmış yazılar: yayın anı gelen yazılar için takipçi/abone/etiket bildirimlerini gönder.
Artisan::command('posts:announce-scheduled', function () {
    $announcer = app(\App\Services\PostPublicationAnnouncer::class);
    $count = 0;
    \App\Models\Post::query()
        ->where('publication_announcement_pending', true)
        ->where('is_published', true)->where('is_draft', false)->where('is_spam', false)
        ->whereNotNull('published_at')->where('published_at', '<=', now())
        ->with('user')->orderBy('published_at')->limit(200)->get()
        ->each(function (\App\Models\Post $post) use ($announcer, &$count): void {
            // Aynı anda çalışan iki zamanlayıcı aynı yazıyı iki kez duyurmasın.
            $claimed = \App\Models\Post::query()->whereKey($post->id)->where('publication_announcement_pending', true)
                ->update(['publication_announcement_pending' => false]);
            if (! $claimed || ! $post->user) return;
            $announcer->announce($post, $post->user);
            app(\App\Services\CollectibleService::class)->checkCategoryPublication($post->user);
            $count++;
        });
    $this->info("Duyurulan zamanlanmış yazı: {$count}");
})->purpose('Announce scheduled posts whose publication time has arrived');

Schedule::command('posts:announce-scheduled')
    ->everyMinute()
    ->name('posts-announce-scheduled')
    ->withoutOverlapping(10);

// Yeni yazıların Facebook ve X'te paylaşımı (anahtarlar .env dosyasında; boşsa çalışmaz).
Schedule::command('social:share')
    ->everyFiveMinutes()
    ->name('social-share')
    ->withoutOverlapping(10);

// Haftalık e-posta özeti (isteğe bağlı; Ayarlar > Bildirimler > E-posta).
Schedule::command('digest:weekly')
    ->weeklyOn(0, '10:00')
    ->timezone('Europe/Istanbul')
    ->name('weekly-digest')
    ->withoutOverlapping(120)
    ->runInBackground();

Artisan::command('digest:weekly {--user= : Yalnız bu kullanıcıya gönder (deneme)} {--force : Son gönderimden bu yana 6 gün geçmemiş olsa da gönder}', function () {
    $service = app(\App\Services\WeeklyDigestService::class);
    $sent = 0;
    $query = \App\Models\User::query()->whereNotNull('email')->whereNotNull('email_verified_at')
        ->when($this->option('user'), fn ($query, $id) => $query->whereKey($id))
        ->where('notification_preferences->weekly_digest', true);
    $query->chunkById(200, function ($users) use ($service, &$sent): void {
        foreach ($users as $user) {
            $preferences = $user->notification_preferences ?? [];
            $last = data_get($preferences, 'weekly_digest_sent_at');
            if (! $this->option('force') && $last && \Illuminate\Support\Carbon::parse($last)->gt(now()->subDays(6))) continue;
            ['personal' => $personal, 'posts' => $posts] = $service->postsFor($user);
            if ($posts->isEmpty()) continue;
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\WeeklyDigest($user, $posts, $personal));
                $preferences['weekly_digest_sent_at'] = now()->toIso8601String();
                $user->forceFill(['notification_preferences' => $preferences])->saveQuietly();
                $sent++;
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    });
    $this->info("Gönderilen haftalık özet: {$sent}");
})->purpose('Send the weekly email digest to users who opted in');

// İsteğe bağlı: ana sayfa SEO başlığı ve açıklamasını önerilen metinlerle güncelle (Yönetim panelinden de yapılabilir).
Artisan::command('seo:apply-home-defaults {--force : Mevcut değerlerin üstüne yaz}', function () {
    $settings = \App\Models\SiteSetting::current();
    if (! $settings) { $this->error('Site ayarı kaydı bulunamadı.'); return 1; }
    $changes = [];
    foreach (['home_seo_title' => config('seo.home_title'), 'home_seo_description' => config('seo.home_description')] as $column => $value) {
        if ($this->option('force') || blank($settings->{$column})) $changes[$column] = $value;
    }
    if ($changes === []) { $this->warn('Değerler zaten dolu. Üstüne yazmak için --force kullanın.'); return 0; }
    $settings->forceFill($changes)->save();
    foreach ($changes as $column => $value) $this->line("{$column}: {$value}");
    $this->info('Ana sayfa SEO alanları güncellendi.');
    return 0;
})->purpose('Set the recommended home page SEO title and description');

// Silinen reels, kanal ya da üyelerden kalan videolu yanıt dosyaları.
Schedule::call(fn () => \App\Support\SchemaFeatures::has('reel_comments', 'video_path') ? \App\Models\ReelComment::pruneVideos() : 0)->dailyAt('04:40')->name('reels-prune-comment-videos')->withoutOverlapping();
