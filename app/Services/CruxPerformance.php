<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CruxPerformance
{
    public const METRICS = [
        'largest_contentful_paint' => ['LCP', 'Largest Contentful Paint', 2500, 4000, 'seconds'],
        'interaction_to_next_paint' => ['INP', 'Interaction to Next Paint', 200, 500, 'ms'],
        'cumulative_layout_shift' => ['CLS', 'Cumulative Layout Shift', 0.1, 0.25, 'number'],
        'first_contentful_paint' => ['FCP', 'First Contentful Paint', 1800, 3000, 'seconds'],
        'experimental_time_to_first_byte' => ['TTFB', 'Time to First Byte', 800, 1800, 'seconds'],
    ];

    public function refresh(string $strategy, string $key): array
    {
        $results = [];
        foreach (['url' => 'https://ografi.com/', 'origin' => 'https://ografi.com'] as $scope => $target) {
            try {
                $response = Http::acceptJson()->asJson()->connectTimeout(5)->timeout(15)
                    ->withQueryParameters(['key' => $key])
                    ->post('https://chromeuxreport.googleapis.com/v1/records:queryRecord', [
                        $scope => $target,
                        'formFactor' => $strategy === 'mobile' ? 'PHONE' : 'DESKTOP',
                        'metrics' => array_keys(self::METRICS),
                    ]);
                if ($response->status() === 404) {
                    $results[$scope] = ['state' => 'unavailable', 'message' => 'Bu kapsam için Google yeterli gerçek kullanıcı verisi sunmuyor.'];
                } elseif (!$response->successful()) {
                    $results[$scope] = ['state' => 'error', 'message' => 'CrUX API HTTP '.$response->status().'. '.($response->status() === 403 ? 'Chrome UX Report API hizmetini ve API anahtarı izinlerini kontrol edin.' : 'Daha sonra yeniden ölçün.')];
                } else {
                    $record = $response->json('record');
                    $results[$scope] = is_array($record) ? self::normalize($record) : ['state' => 'error', 'message' => 'Google geçerli bir kayıt döndürmedi.'];
                }
            } catch (\Throwable $e) {
                Log::warning('CrUX request failed', ['strategy' => $strategy, 'scope' => $scope, 'exception' => get_class($e)]);
                $results[$scope] = ['state' => 'error', 'message' => 'CrUX API bağlantısı başarısız oldu.'];
            }
            $results[$scope]['checked_at'] = now()->toIso8601String();
        }
        $disk = Storage::disk('local');
        $path = 'seo/crux-'.$strategy.'.json';
        if (!$disk->put($path, json_encode($results, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE))) {
            throw new \RuntimeException('CrUX report could not be saved');
        }

        return $results;
    }

    public static function normalize(array $record): array
    {
        $metrics = [];
        foreach (self::METRICS as $key => [$short, $name, $good, $poor, $unit]) {
            $raw = $record['metrics'][$key] ?? [];
            $value = data_get($raw, 'percentiles.p75');
            if (!is_numeric($value) || (float) $value < 0) {
                continue;
            }
            $value = (float) $value;
            $grade = $value <= $good ? 'good' : ($value <= $poor ? 'needs-improvement' : 'poor');
            $densities = [];
            foreach ($raw['histogram'] ?? [] as $bin) {
                if (is_numeric($bin['density'] ?? null)) {
                    $densities[] = max(0, min(1, (float) $bin['density']));
                }
            }
            $histogram = count($densities) === 3 && array_sum($densities) > 0
                ? array_map(fn ($d) => 100 * $d / array_sum($densities), $densities)
                : [];
            $metrics[$short] = compact('short', 'name', 'value', 'grade', 'unit', 'histogram');
        }

        $assessment = 'insufficient';
        if (isset($metrics['LCP'], $metrics['CLS'])) {
            $assessment = collect(['LCP', 'CLS', 'INP'])->contains(fn ($key) => isset($metrics[$key]) && $metrics[$key]['grade'] !== 'good') ? 'failed' : 'passed';
        }

        return [
            'state' => $metrics ? 'available' : 'unavailable',
            'message' => $metrics ? null : 'Yeterli gerçek kullanıcı verisi yok.',
            'metrics' => $metrics,
            'assessment' => $assessment,
            'period' => [
                'first' => self::date(data_get($record, 'collectionPeriod.firstDate')),
                'last' => self::date(data_get($record, 'collectionPeriod.endDate')),
            ],
        ];
    }

    private static function date(mixed $value): ?string
    {
        if (!is_array($value) || !isset($value['year'], $value['month'], $value['day'])) {
            return null;
        }
        return sprintf('%02d.%02d.%04d', $value['day'], $value['month'], $value['year']);
    }
}
