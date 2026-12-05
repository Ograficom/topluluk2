<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class PageSpeedCheck extends Command
{
    protected $signature = 'seo:pagespeed';
    protected $description = 'Measure public site performance using Google PageSpeed Insights';

    public function handle(): int
    {
        $key = trim((string) config('services.pagespeed.key'));
        if ($key === '') {
            $this->error('PAGESPEED_API_KEY eksik.');
            return self::FAILURE;
        }
        $lock = Cache::lock('seo.pagespeed.running', 600);
        if (!$lock->get()) {
            $this->warn('Performans testi zaten çalışıyor.');
            return self::FAILURE;
        }
        try {
            $disk = Storage::disk('local');
            $path = 'seo/pagespeed-history.json';
            $history = $disk->exists($path) ? json_decode($disk->get($path), true) : [];
            $history = is_array($history) ? $history : [];
            $failed = false;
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
                        $this->error($strategy.': Google API HTTP '.$response->status());
                        $failed = true;
                        continue;
                    }
                    $data = $response->json('lighthouseResult');
                    if (!is_array($data) || !is_numeric(data_get($data, 'categories.performance.score'))) {
                        $this->error($strategy.': Google ölçüm sonucu döndürmedi.');
                        $failed = true;
                        continue;
                    }
                    $audits = $data['audits'] ?? [];
                    $suggestions = collect($audits)->filter(fn ($audit) => ($audit['scoreDisplayMode'] ?? '') === 'numeric' && is_numeric($audit['score'] ?? null) && $audit['score'] < 0.9 && isset($audit['details']['overallSavingsMs']))
                        ->sortByDesc(fn ($audit) => $audit['details']['overallSavingsMs'])->take(8)->map(fn ($audit) => [
                            'title' => $audit['title'] ?? '',
                            'display' => $audit['displayValue'] ?? '',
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
                    $this->error($strategy.': ölçüm veya kayıt başarısız; ağ ve dosya izinlerini kontrol edin.');
                }
            }
            return $failed ? self::FAILURE : self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
