<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tek bir adres standardı: http://ografi.com/... ve www.ografi.com/... istekleri, APP_URL'deki
 * şema ve alan adına (ör. https://ografi.com) 301 ile yönlenir. Yalnız üretimde, APP_URL https
 * iken ve GET/HEAD isteklerinde çalışır. Vekil sunucu (Cloudflare, nginx) arkasında döngüye
 * girmemek için X-Forwarded-Proto ve CF-Visitor başlıkları da HTTPS sayılır.
 * Kapatmak için: SEO_CANONICAL_REDIRECT=false
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->enabled() || ! in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $canonical = parse_url((string) config('app.url'));
        $canonicalHost = strtolower((string) ($canonical['host'] ?? ''));
        $canonicalScheme = strtolower((string) ($canonical['scheme'] ?? 'https'));
        $host = strtolower($request->getHost());

        // Yalnız bilinen varyantlar: aynı alan adı ya da onun www. öneki. Başka alan adlarına dokunulmaz.
        $isWww = $host === 'www.'.$canonicalHost;
        if ($host !== $canonicalHost && ! $isWww) {
            return $next($request);
        }

        $needsHttps = $canonicalScheme === 'https' && ! $this->isHttps($request);
        if (! $needsHttps && ! $isWww) {
            return $next($request);
        }

        $target = $canonicalScheme.'://'.$canonicalHost
            .(isset($canonical['port']) ? ':'.$canonical['port'] : '')
            .$request->getRequestUri();

        return redirect()->to($target, 301)->setPublic()->setMaxAge(3600);
    }

    private function enabled(): bool
    {
        if (! config('seo.canonical_redirect', true)) return false;
        if (! app()->environment('production') && ! config('seo.canonical_redirect_any_env')) return false;
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        return $host !== '' && $host !== 'localhost' && ! filter_var($host, FILTER_VALIDATE_IP);
    }

    private function isHttps(Request $request): bool
    {
        if ($request->isSecure()) return true;
        $forwarded = strtolower((string) $request->headers->get('X-Forwarded-Proto', ''));
        if ($forwarded !== '' && str_contains($forwarded, 'https')) return true;
        if (strtolower((string) $request->headers->get('X-Forwarded-Ssl', '')) === 'on') return true;
        if (str_contains(strtolower((string) $request->headers->get('CF-Visitor', '')), '"https"')) return true;

        return strtolower((string) $request->server('HTTP_X_FORWARDED_SCHEME', '')) === 'https';
    }
}
