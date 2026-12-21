<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CruxPerformance;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PageSpeedCheck extends Command
{
    protected $signature = 'seo:pagespeed';
    protected $description = 'Measure public site performance using Google PageSpeed Insights';

    public function handle(): int
    {
        $key = trim((string) config('services.pagespeed.key'));
        if ($key === '') {
            Cache::forget('seo.pagespeed.requested');
            $this->status('failed', ['report' => 'PAGESPEED_API_KEY eksik.']);
            $this->error('PAGESPEED_API_KEY eksik.');
            return self::FAILURE;
        }
        $lock = Cache::lock('seo.pagespeed.running', 600);
        if (!$lock->get()) {
            $this->warn('Performans testi zaten çalışıyor.');
            return self::FAILURE;
        }
        $errors = [];
        try {
            $this->status('running');
            Cache::forget('seo.pagespeed.requested');
            $disk = Storage::disk('local');
            $path = 'seo/pagespeed-history.json';
            $history = $disk->exists($path) ? json_decode($disk->get($path), true) : [];
            $history = is_array($history) ? $history : [];
            $failed = false;
            $cruxKey = trim((string) config('services.crux.key')) ?: $key;
            foreach (['mobile', 'desktop'] as $strategy) {
                try {
                    $field = app(CruxPerformance::class)->refresh($strategy, $cruxKey);
                    foreach ($field as $scope => $record) {
                        $this->info('CrUX '.$strategy.' '.$scope.': '.($record['state'] === 'available' ? 'OK' : $record['message']));
                    }
                } catch (\Throwable $e) {
                    Log::warning('CrUX report failed', ['strategy' => $strategy, 'exception' => get_class($e)]);
                    $this->warn('CrUX '.$strategy.': gerçek kullanıcı verileri kaydedilemedi.');
                }
            }
            foreach (['mobile', 'desktop'] as $strategy) {
                try {
                    $response = Http::acceptJson()->timeout(120)->get('https://www.googleapis.com/pagespeedonline/v5/runPagespeed', [
                        'url' => 'https://ografi.com/',
                        'strategy' => $strategy,
                        'category' => 'performance',
                        'key' => $key,
                        'locale' => 'tr',
                    ]);
                    if (!$response->successful()) {
                        $reason = $response->json('error.status');
                        $reason = is_string($reason) && preg_match('/^[A-Z_]{1,60}$/', $reason) ? ' ('.$reason.')' : '';
                        $errors[$strategy] = 'Google API HTTP '.$response->status().$reason;
                        $this->error($strategy.': '.$errors[$strategy]);
                        $failed = true;
                        continue;
                    }
                    $data = $response->json('lighthouseResult');
                    if (!is_array($data) || !is_numeric(data_get($data, 'categories.performance.score'))) {
                        $errors[$strategy] = 'Google geçerli ölçüm sonucu döndürmedi.';
                        $this->error($strategy.': '.$errors[$strategy]);
                        $failed = true;
                        continue;
                    }
                    $audits = $data['audits'] ?? [];
                    $suggestions = collect($audits)->filter(fn ($audit) => ($audit['scoreDisplayMode'] ?? '') === 'numeric' && is_numeric($audit['score'] ?? null) && $audit['score'] < 0.9 && isset($audit['details']['overallSavingsMs']))
                        ->sortByDesc(fn ($audit) => $audit['details']['overallSavingsMs'])->take(8)->map(fn ($audit) => [
                            'title' => $audit['title'] ?? '',
                            'display' => $audit['displayValue'] ?? '',
                            'savings_ms' => (int) round((float) ($audit['details']['overallSavingsMs'] ?? 0)),
                        ])->values()->all();
                    $row = [
                        'at' => now()->toIso8601String(),
                        'strategy' => $strategy,
                        'score' => (int) round(data_get($data, 'categories.performance.score') * 100),
                        'lcp' => data_get($audits, 'largest-contentful-paint.numericValue'),
                        'cls' => data_get($audits, 'cumulative-layout-shift.numericValue'),
                        'tbt' => data_get($audits, 'total-blocking-time.numericValue'),
                        'fcp' => data_get($audits, 'first-contentful-paint.numericValue'),
                        'suggestions' => $suggestions,
                    ];
                    $history[] = $row;
                    if (!$disk->put($path, json_encode(array_slice($history, -180), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE))) {
                        throw new \RuntimeException('Rapor kaydedilemedi.');
                    }
                    $this->info($strategy.': '.$row['score'].'/100');
                } catch (\Throwable $e) {
                    $failed = true;
                    $errors[$strategy] = 'Ölçüm veya kayıt başarısız; ağ ve dosya izinlerini kontrol edin.';
                    // HTTP exception messages may contain the API key; log only the type.
                    Log::warning('PageSpeed measurement failed', ['strategy' => $strategy, 'exception' => get_class($e)]);
                    $this->error($strategy.': '.$errors[$strategy]);
                }
            }
            $this->status($failed ? 'failed' : 'completed', $errors);
            return $failed ? self::FAILURE : self::SUCCESS;
        } catch (\Throwable $e) {
            Log::warning('PageSpeed report failed', ['exception' => get_class($e)]);
            $this->status('failed', ['report' => 'Ölçüm geçmişi okunamadı veya kaydedilemedi.']);
            $this->error('Ölçüm geçmişi okunamadı veya kaydedilemedi.');
            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }

    private function status(string $state, array $errors = []): void
    {
        Cache::put('seo.pagespeed.status', [
            'state' => $state,
            'at' => now()->toIso8601String(),
            'errors' => $errors,
        ], now()->addDays(7));
    }
}
