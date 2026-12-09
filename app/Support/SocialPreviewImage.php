<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Metadata for the actual share image, without making remote HTTP requests. */
final class SocialPreviewImage
{
    public static function describe(string $url): array
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($url === '') return ['url' => ''];
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            $url = url($url);
        }
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) return ['url' => $url];

        $host = strtolower($parts['host'] ?? '');
        $configured = parse_url((string) config('app.url'));
        $assetHost = strtolower((string) parse_url(asset('/'), PHP_URL_HOST));
        $local = $host !== '' && in_array($host, array_filter([
            strtolower((string) ($configured['host'] ?? '')),
            strtolower(request()->getHost()),
            $assetHost,
        ]), true);

        // Use HTTPS for our own public files when the configured site is HTTPS.
        if ($local && ($configured['scheme'] ?? '') === 'https' && $parts['scheme'] === 'http') {
            $url = 'https://'.substr($url, 7);
        }
        $result = ['url' => $url];
        if (! $local) return $result;

        $path = ltrim(rawurldecode($parts['path'] ?? ''), '/');
        if ($path === '' || str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) return $result;
        if (! preg_match('/\.(?:jpe?g|png|gif|webp)$/i', $path)) return $result;

        try {
            if (str_starts_with($path, 'storage/')) {
                $relative = substr($path, 8);
                $disk = Storage::disk('public');
                if (! $disk->exists($relative)) return $result;
                $file = $disk->path($relative);
            } else {
                $file = public_path($path);
            }
            if (! is_file($file) || ! is_readable($file)) return $result;
            $info = @getimagesize($file);
            if (is_array($info) && in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
                $result['width'] = $info[0];
                $result['height'] = $info[1];
                $result['type'] = $info['mime'];
            }
        } catch (\Throwable) {
            // Metadata is optional; don't break the article if storage is unavailable.
        }

        return $result;
    }
}
