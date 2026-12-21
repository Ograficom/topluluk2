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

        $all = collect(is_array($history) ? $history : [])->filter(fn ($row) => is_array($row) && isset($row['strategy'], $row['at']))->values();
        $history = $all->reverse()->values();
        $latest = $history->unique('strategy')->keyBy('strategy');
        // Bir önceki ölçüm (puan değişimini göstermek için).
        $previous = collect(['mobile', 'desktop'])->mapWithKeys(fn ($s) => [$s => $history->where('strategy', $s)->values()->get(1)]);

        return [
            'trend' => $this->trend($all),
            'previous' => $previous,
            'thresholds' => self::THRESHOLDS,
            'configured' => filled(config('services.pagespeed.key')),
            'status' => Cache::get('seo.pagespeed.status', []),
            'requested' => $this->measurementRequested(),
            'launchFailed' => Cache::has('seo.pagespeed.requested') && !$this->measurementRequested() && !$this->measurementRunning(),
            'running' => $this->measurementRunning(),
            'historyError' => $historyError,
            'fieldData' => $fieldData,
            'latest' => $latest,
            'history' => $history->take(30),
        ];
    }

    /** Lighthouse laboratuvar eşikleri: [iyi üst sınır, kötü alt sınır]. Puanda yüksek olan iyidir. */
    public const THRESHOLDS = [
        'score' => [90, 50],
        'lcp' => [2500, 4000],
        'fcp' => [1800, 3000],
        'tbt' => [200, 600],
        'cls' => [0.1, 0.25],
    ];

    /** Son 30 günün trend grafiği verisi (SVG koordinatları sunucuda hesaplanır; wire:poll ile sorunsuz yenilenir). */
    private function trend(\Illuminate\Support\Collection $rows): array
    {
        $tz = 'Europe/Istanbul';
        $byDay = [];
        foreach ($rows as $row) {
            try {
                $day = \Illuminate\Support\Carbon::parse($row['at'])->timezone($tz)->format('Y-m-d');
            } catch (\Throwable) {
                continue;
            }
            $byDay[$day][$row['strategy']] = $row; // günün son ölçümü
        }
        ksort($byDay);
        $days = array_slice(array_keys($byDay), -30);

        $w = 860; $h = 250; $l = 44; $r = 14; $t = 14; $b = 30;
        $iw = $w - $l - $r; $ih = $h - $t - $b;
        $n = count($days);
        $x = fn (int $i) => round($l + ($n > 1 ? $i * $iw / ($n - 1) : $iw / 2), 1);

        $charts = [];
        foreach (['score', 'lcp', 'tbt', 'cls', 'fcp'] as $metric) {
            [$good, $poor] = self::THRESHOLDS[$metric];
            $values = [];
            foreach ($days as $d) {
                foreach (['mobile', 'desktop'] as $s) {
                    $v = $byDay[$d][$s][$metric] ?? null;
                    if (is_numeric($v)) $values[] = (float) $v;
                }
            }
            $max = $metric === 'score' ? 100 : max($poor * 1.25, ($values ? max($values) : 0) * 1.1);
            $y = fn (float $v) => round($t + $ih - min($v, $max) / $max * $ih, 1);

            $lines = [];
            foreach (['mobile', 'desktop'] as $s) {
                $pts = [];
                foreach ($days as $i => $d) {
                    $v = $byDay[$d][$s][$metric] ?? null;
                    if (is_numeric($v)) {
                        $pts[] = ['x' => $x($i), 'y' => $y((float) $v), 'v' => (float) $v, 'day' => $d];
                    }
                }
                $lines[$s] = $pts;
            }

            $gy = $y((float) $good); $py = $y((float) $poor);
            $bands = $metric === 'score'
                ? [['y' => $t, 'h' => $gy - $t, 'c' => 'good'], ['y' => $gy, 'h' => $py - $gy, 'c' => 'avg'], ['y' => $py, 'h' => $t + $ih - $py, 'c' => 'poor']]
                : [['y' => $t, 'h' => max(0, $py - $t), 'c' => 'poor'], ['y' => $py, 'h' => $gy - $py, 'c' => 'avg'], ['y' => $gy, 'h' => $t + $ih - $gy, 'c' => 'good']];

            $ticks = [];
            foreach ([0, .25, .5, .75, 1] as $f) {
                $ticks[] = ['y' => $y($max * $f), 'v' => $max * $f];
            }

            $charts[$metric] = compact('lines', 'bands', 'ticks', 'max');
        }

        $xLabels = [];
        if ($n) {
            foreach (array_unique([0, intdiv($n - 1, 2), $n - 1]) as $i) {
                $xLabels[] = ['x' => $x($i), 'label' => \Illuminate\Support\Carbon::parse($days[$i])->locale('tr')->translatedFormat('j M')];
            }
        }

        return ['w' => $w, 'h' => $h, 'l' => $l, 'r' => $r, 't' => $t, 'b' => $b, 'days' => $n, 'xLabels' => $xLabels, 'charts' => $charts];
    }
}
