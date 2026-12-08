<?php

namespace App\Console\Commands;

use App\Models\SitemapSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SearchConsoleSync extends Command
{
    protected $signature = 'seo:google-sync {--inspect : Inspect current sitemap post URLs}';
    protected $description = 'Submit the sitemap and optionally read Google index status';

    public function handle(): int
    {
        try {
            $settings = SitemapSetting::current();
            if (!$settings->enabled) {
                $this->warn('Sitemap kapalı.');
                return self::FAILURE;
            }
            $path = storage_path('app/private/google-search-console.json');
            if (!is_readable($path)) {
                throw new RuntimeException('Search Console JSON dosyası okunamıyor.');
            }
            $credentials = json_decode(file_get_contents($path), true);
            if (!is_array($credentials) || ($credentials['type'] ?? '') !== 'service_account' || empty($credentials['client_email']) || empty($credentials['private_key'])) {
                throw new RuntimeException('Geçerli hizmet hesabı JSON dosyası gerekli.');
            }
            $encode = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
            $now = time();
            $jwt = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR)).'.'.$encode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/webmasters',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ], JSON_THROW_ON_ERROR));
            if (!openssl_sign($jwt, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Hizmet hesabı anahtarı ile imzalama başarısız.');
            }
            $tokenResponse = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt.'.'.$encode($signature),
            ]);
            $token = $tokenResponse->json('access_token');
            if (!$tokenResponse->successful() || !is_string($token) || $token === '') {
                throw new RuntimeException('Google kimlik doğrulama başarısız: HTTP '.$tokenResponse->status());
            }
            $http = Http::withToken($token)->acceptJson()->timeout(20);
            $base = rtrim($settings->base_url ?: config('app.url'), '/');
            $host = parse_url($base, PHP_URL_HOST);
            $sites = $http->get('https://www.googleapis.com/webmasters/v3/sites');
            if (!$sites->successful()) {
                throw new RuntimeException('Google mülk listesi alınamadı: HTTP '.$sites->status());
            }
            $site = null;
            foreach ([$base.'/', 'sc-domain:'.$host] as $candidate) {
                foreach ($sites->json('siteEntry', []) as $entry) {
                    if (($entry['siteUrl'] ?? '') === $candidate && in_array($entry['permissionLevel'] ?? '', ['siteOwner', 'siteFullUser'], true)) {
                        $site = $candidate;
                        break 2;
                    }
                }
            }
            if (!$site) {
                throw new RuntimeException('Search Console mülkünde hizmet hesabına Tam erişim verin.');
            }
            $sitemap = $base.'/sitemap.xml';
            $xml = app(\App\Services\SitemapService::class)->xml();
            $fingerprint = hash('sha256', $xml);
            $cacheKey = 'seo.google.sitemap.'.hash('sha256', $site.$sitemap);
            if (Cache::get($cacheKey) !== $fingerprint) {
                $response = $http->send('PUT', 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/sitemaps/'.rawurlencode($sitemap));
                if (!$response->successful()) {
                    throw new RuntimeException('Sitemap gönderilemedi: HTTP '.$response->status());
                }
                Cache::put($cacheKey, $fingerprint, now()->addDays(7));
                $this->info('Sitemap Google Search Console API tarafından kabul edildi.');
            } else {
                $this->info('Sitemap değişmedi; tekrar gönderilmedi.');
            }
            if ($this->option('inspect')) {
                $rows = [];
                // Inspect only URLs actually present in the current canonical sitemap.
                $document = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
                if ($document === false) {
                    throw new RuntimeException('Sitemap XML okunamadı.');
                }
                $document->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
                $urls = collect($document->xpath('/s:urlset/s:url/s:loc') ?: [])
                    ->map(fn ($loc) => (string) $loc)
                    ->filter(fn (string $url) => str_starts_with($url, $base.'/posts/'))
                    ->unique()->take(50);
                $inspectionFailed = false;
                foreach ($urls as $url) {
                    $slug = rawurldecode(substr($url, strlen($base.'/posts/')));
                    $response = $http->post('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', [
                        'inspectionUrl' => $url, 'siteUrl' => $site, 'languageCode' => 'tr-TR',
                    ]);
                    if (!$response->successful()) {
                        $this->warn('URL denetimi durduruldu: HTTP '.$response->status());
                        $inspectionFailed = true;
                        break;
                    }
                    $result = $response->json('inspectionResult.indexStatusResult', []);
                    $rows[] = [$slug, $result['coverageState'] ?? 'Bilinmiyor', $result['lastCrawlTime'] ?? '-', $result['pageFetchState'] ?? '-', $result['robotsTxtState'] ?? '-', $result['indexingState'] ?? '-'];
                }
                $this->table(['Gönderi', 'Google durumu', 'Son tarama', 'Sayfa erişimi', 'Robots.txt', 'İndeks izni'], $rows);
                $this->info(count($rows).'/'.$urls->count().' sitemap gönderisi denetlendi.');
                if ($inspectionFailed) return self::FAILURE;
            }
            return self::SUCCESS;
        } catch (\Throwable $e) {
            // Do not log HTTP request bodies, private keys or access tokens.
            $this->error($e instanceof RuntimeException && get_class($e) === RuntimeException ? $e->getMessage() : 'Search Console bağlantısı başarısız; dosya izinlerini ve ağ bağlantısını kontrol edin.');
            return self::FAILURE;
        }
    }
}
