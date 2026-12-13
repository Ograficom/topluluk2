<?php

namespace App\Support;

/** Kanonik adresleri APP_URL'deki şema ve alan adına (https://ografi.com) eşitler. */
final class CanonicalUrl
{
    public static function normalize(string $url): string
    {
        $app = parse_url((string) config('app.url'));
        $parts = parse_url($url);
        if (! $app || ! $parts || empty($app['host']) || empty($parts['host'])) return $url;

        $appHost = strtolower($app['host']);
        $host = strtolower($parts['host']);
        if ($host !== $appHost && $host !== 'www.'.$appHost) return $url;

        // Sitenin kendi alanındaki http:// ve www. varyantları tek adrese iner; başka alanlar olduğu gibi kalır.
        return ($app['scheme'] ?? 'https').'://'.$appHost
            .(isset($app['port']) ? ':'.$app['port'] : '')
            .($parts['path'] ?? '/')
            .(isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '');
    }
}
