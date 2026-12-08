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
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/rss-schedule.log'));

// Koleksiyon: biten ayın yazar ve yorumcu rozetleri (bir kez), yıl rozetleri ve seriler.
Schedule::command('koleksiyon:dagit')
    ->dailyAt('00:20')
    ->timezone('Europe/Istanbul')
    ->name('koleksiyon-dagit')
    ->withoutOverlapping();

Artisan::command('seo:sitemap-check', function () {
    $settings = \App\Models\SitemapSetting::current();
    $published = \App\Models\Post::query()->published();
    $eligible = (clone $published)->whereNull('advertisement_id')->where('is_adult', false)->whereNotNull('slug');
    $this->table(['Kontrol', 'Sonuç'], [
        ['Yayımlanmış gönderi', (clone $published)->count()],
        ['Reklamsız, yetişkin olmayan, slug bulunan gönderi', $eligible->count()],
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
    ->dailyAt('05:00')
    ->timezone('Europe/Istanbul')
    ->when(fn () => filled(config('services.pagespeed.key')))
    ->name('pagespeed-daily')
    ->withoutOverlapping(15)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/pagespeed.log'));

Schedule::command('seo:pagespeed')
    ->everyMinute()
    ->when(fn () => filled(config('services.pagespeed.key')) && \Illuminate\Support\Facades\Cache::has('seo.pagespeed.requested'))
    ->name('pagespeed-manual')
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
