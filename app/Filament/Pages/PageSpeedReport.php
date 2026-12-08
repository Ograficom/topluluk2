<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\PhpExecutableFinder;

class PageSpeedReport extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Ayarlar';
    protected static ?string $navigationLabel = 'Web performansı';
    protected static ?string $title = 'Web performansı';
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected string $view = 'filament.pages.page-speed-report';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('measure')
                ->label('Şimdi test et')
                ->icon(Heroicon::OutlinedPlay)
                ->disabled(fn (): bool => $this->measurementRequested() || $this->measurementRunning())
                ->action(fn () => $this->startMeasurement()),
        ];
    }

    private function startMeasurement(): void
    {
        abort_unless(static::canAccess(), 403);

        if (blank(trim((string) config('services.pagespeed.key')))) {
            Notification::make()->title('API anahtarı eksik')->body('PAGESPEED_API_KEY sunucuda tanımlanmalı.')->danger()->send();
            return;
        }

        $lock = Cache::lock('seo.pagespeed.launching', 15);
        if (!$lock->get()) {
            return;
        }

        try {
            if ($this->measurementRequested() || $this->measurementRunning()) {
                return;
            }

            // The manual test does not wait for cron or occupy a web/queue worker.
            $php = (new PhpExecutableFinder())->find(false);
            if (!$php) {
                throw new \RuntimeException('PHP CLI not found');
            }

            Cache::put('seo.pagespeed.requested', now()->toIso8601String(), now()->addMinutes(10));

            $command = 'nohup '.escapeshellarg($php).' '.escapeshellarg(base_path('artisan'))
                .' seo:pagespeed </dev/null >/dev/null 2>&1 & echo $!';

            $result = Process::path(base_path())->timeout(5)->run($command);

            if (!$result->successful() || !ctype_digit(trim($result->output()))) {
                throw new \RuntimeException('PageSpeed process could not be launched');
            }

            Notification::make()->title('Test başlatılıyor')->body('Mobil ve masaüstü ölçümleri bu sayfada otomatik güncellenir.')->success()->send();
        } catch (\Throwable $e) {
            Cache::forget('seo.pagespeed.requested');
            Cache::put('seo.pagespeed.status', [
                'state' => 'failed',
                'at' => now()->toIso8601String(),
                'errors' => ['report' => 'PHP CLI işlemi başlatılamadı. Sunucunun işlem çalıştırma izinlerini kontrol edin.'],
            ], now()->addDays(7));
            Log::warning('PageSpeed manual launch failed', ['exception' => get_class($e)]);
            Notification::make()->title('Test başlatılamadı')->body('Sunucu işlem çalıştırma izinlerini kontrol edin.')->danger()->send();
        } finally {
            $lock->release();
        }
    }

    private function measurementRequested(): bool
    {
        $requested = Cache::get('seo.pagespeed.requested');
        return is_string($requested)
            && \Illuminate\Support\Carbon::parse($requested)->gt(now()->subSeconds(30));
    }

    private function measurementRunning(): bool
    {
        $status = Cache::get('seo.pagespeed.status', []);
        return ($status['state'] ?? null) === 'running'
            && isset($status['at'])
            && \Illuminate\Support\Carbon::parse($status['at'])->gt(now()->subMinutes(10));
    }

    public function getViewData(): array
    {
        $history = [];
        $historyError = false;
        try {
            $disk = Storage::disk('local');
            if ($disk->exists('seo/pagespeed-history.json')) {
                $history = json_decode($disk->get('seo/pagespeed-history.json'), true, 512, JSON_THROW_ON_ERROR);
                $historyError = !is_array($history);
            }
        } catch (\Throwable $e) {
            $historyError = true;
            $history = [];
        }
        $fieldData = [];
        foreach (['mobile', 'desktop'] as $strategy) {
            try {
                $disk = Storage::disk('local');
                $path = 'seo/crux-'.$strategy.'.json';
                if ($disk->exists($path)) {
                    $decoded = json_decode($disk->get($path), true, 512, JSON_THROW_ON_ERROR);
                    $fieldData[$strategy] = is_array($decoded) ? $decoded : [];
                }
            } catch (\Throwable $e) {
                $fieldData[$strategy] = ['url' => ['state' => 'error', 'message' => 'CrUX raporu okunamadı. Dosya izinlerini kontrol edin.']];
            }
        }

        $history = collect(is_array($history) ? $history : [])->filter(fn ($row) => is_array($row))->reverse()->values();
        return [
            'configured' => filled(config('services.pagespeed.key')),
            'status' => Cache::get('seo.pagespeed.status', []),
            'requested' => $this->measurementRequested(),
            'launchFailed' => Cache::has('seo.pagespeed.requested') && !$this->measurementRequested() && !$this->measurementRunning(),
            'running' => $this->measurementRunning(),
            'historyError' => $historyError,
            'fieldData' => $fieldData,
            'latest' => $history->unique('strategy')->keyBy('strategy'),
            'history' => $history->take(30),
        ];
    }
}
