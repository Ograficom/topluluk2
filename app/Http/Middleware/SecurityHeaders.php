<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Güvenlik başlıkları (2026-12-14). Sitenin hiçbir kaynağını kısıtlamayan, bozmayan bir temel:
 * - CSP yalnız çerçeveleme, <base>, eklenti (object) ve http→https yükseltmesini düzenler; betik/stil/görsel
 *   kaynakları serbest kalır (Google Ads, YouTube, Wikimedia vb. çalışmaya devam eder).
 * - Kamera/mikrofon/konum yalnız sitenin kendisine açık (sesli mesaj, santral, harita gibi özellikler için).
 * Önceden başka bir katmanın (ör. Cloudflare) eklediği başlık varsa ezilmez.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(self), geolocation=(self), payment=(), usb=(), browsing-topics=()',
            'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self' https:; upgrade-insecure-requests",
        ];
        if (! config('app.debug') && $request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
