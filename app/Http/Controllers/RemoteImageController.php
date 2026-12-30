<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/** Bağlantısı verilen görseli editöre aktarır; dosya, gönderi kaydedilene kadar saklanmaz. */
class RemoteImageController extends Controller
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_REDIRECTS = 3;
    private const MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function __invoke(Request $request): Response
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:4096']])['url'];
        $body = $this->download(trim($url));

        $mime = @getimagesizefromstring($body)['mime'] ?? null;
        if (! in_array($mime, self::MIME_TYPES, true)) {
            $this->fail('Bağlantı JPG, PNG, GIF veya WEBP görseline ait değil.');
        }

        return response($body, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function download(string $url): string
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$host, $ip] = $this->publicTarget($url);

            try {
                $response = Http::withOptions([
                    'allow_redirects' => false,
                    // Denetlenen IP'ye bağlan; ikinci bir DNS yanıtı iç ağa yönlendiremesin.
                    'curl' => [CURLOPT_RESOLVE => [$host.':443:'.$ip]],
                    'progress' => function ($total, $downloaded): void {
                        if ($total > self::MAX_BYTES || $downloaded > self::MAX_BYTES) {
                            throw new \RuntimeException('Remote image is too large.');
                        }
                    },
                ])->connectTimeout(5)->timeout(15)->withHeaders(['Accept' => 'image/*'])->get($url);
            } catch (\Throwable) {
                $this->fail('Görsel indirilemedi. Bağlantıyı ve boyutunu (en fazla 5 MB) kontrol edin.');
            }

            if ($response->redirect()) {
                $url = (string) \GuzzleHttp\Psr7\UriResolver::resolve(
                    new \GuzzleHttp\Psr7\Uri($url),
                    new \GuzzleHttp\Psr7\Uri($response->header('Location'))
                );
                continue;
            }

            $body = $response->body();
            if (! $response->successful() || $body === '' || strlen($body) > self::MAX_BYTES) {
                $this->fail('Görsel indirilemedi. Bağlantıyı ve boyutunu (en fazla 5 MB) kontrol edin.');
            }

            return $body;
        }

        $this->fail('Bağlantı çok fazla yönlendirme yapıyor.');
    }

    /** @return array{0: string, 1: string} */
    private function publicTarget(string $url): array
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || ($parts['port'] ?? 443) !== 443 || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || filter_var($host, FILTER_VALIDATE_IP)) {
            $this->fail('https:// ile başlayan geçerli bir görsel bağlantısı girin.');
        }

        $ips = $this->resolveHost($host);
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) $ips = [];
        }
        if ($ips === []) $this->fail('Bu bağlantıdaki sunucuya erişilemiyor.');

        return [$host, $ips[0]];
    }

    /** @return list<string> */
    protected function resolveHost(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['url' => $message]);
    }
}
