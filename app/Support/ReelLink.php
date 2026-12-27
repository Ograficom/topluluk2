<?php

namespace App\Support;

/** Sosyal medya video bağlantılarını tanır; gömülü oynatıcı adresini üretir. */
final class ReelLink
{
    public const PLATFORMS = [
        'youtube' => 'YouTube',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'tiktok' => 'TikTok',
        'x' => 'X',
    ];

    /** @return array{platform:string,id:string,url:string}|null */
    public static function parse(?string $url): ?array
    {
        $url = trim((string) $url);
        $host = self::host($url);
        if ($host === null) return null;
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'music.youtube.com', 'youtu.be'], true)) {
            $id = $host === 'youtu.be' ? explode('/', ltrim($path, '/'))[0] : ($query['v'] ?? null);
            if (! is_string($id) || $id === '') $id = preg_match('~^/(?:shorts|embed|live|v)/([^/]+)~', $path, $m) ? $m[1] : '';

            return preg_match('/\A[\w-]{11}\z/', $id) ? self::make('youtube', $id, 'https://www.youtube.com/watch?v='.$id) : null;
        }
        if ($host === 'instagram.com' && preg_match('~/(?:p|reels?|tv)/([\w-]{5,60})~', $path, $m)) {
            return self::make('instagram', $m[1], 'https://www.instagram.com/reel/'.$m[1].'/');
        }
        if ($host === 'tiktok.com' && preg_match('~/(?:video|player/v1|embed/v2)/(\d{8,30})~', $path, $m)) {
            $author = preg_match('~^/(@[\w.-]+)/~', $path, $a) ? $a[1] : '@';

            return self::make('tiktok', $m[1], 'https://www.tiktok.com/'.$author.'/video/'.$m[1]);
        }
        if (in_array($host, ['x.com', 'twitter.com'], true) && preg_match('~/status(?:es)?/(\d{5,30})~', $path, $m)) {
            return self::make('x', $m[1], 'https://x.com/i/status/'.$m[1]);
        }
        if ($host === 'facebook.com') {
            $id = preg_match('~/(?:reel|videos(?:/[^/]+)?)/(\d{5,30})~', $path, $m) ? $m[1] : ($query['v'] ?? '');
            if (is_string($id) && preg_match('/\A\d{5,30}\z/', $id)) {
                return self::make('facebook', $id, 'https://www.facebook.com/'.(str_contains($path, '/reel/') ? 'reel/'.$id.'/' : 'watch/?v='.$id));
            }
        }

        return null;
    }

    /** Uygulamaların "paylaş" düğmesinin verdiği, asıl adrese yönlenen kısa bağlantılar. */
    public static function isShort(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return match (self::host($url)) {
            'vm.tiktok.com', 'vt.tiktok.com', 'fb.watch' => true,
            'tiktok.com' => str_starts_with($path, '/t/'),
            'facebook.com' => str_starts_with($path, '/share/'),
            'instagram.com' => str_starts_with($path, '/share/'),
            default => false,
        };
    }

    /** İzin verilen bir platformun alan adı (www./m. atılmış); değilse null. */
    public static function host(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['port'])) return null;
        $host = preg_replace('/^(?:www|m|mobile|web)\./', '', strtolower($parts['host'] ?? ''));

        return in_array($host, [
            'youtube.com', 'youtube-nocookie.com', 'music.youtube.com', 'youtu.be', 'instagram.com', 'facebook.com', 'fb.watch',
            'tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com', 'x.com', 'twitter.com',
        ], true) ? $host : null;
    }

    /** Sessiz ve kendiliğinden başlayan oynatıcı. Instagram ve X gömülü oynatıcısı otomatik başlamayı desteklemez. */
    public static function embedUrl(string $platform, string $id, string $url): string
    {
        return match ($platform) {
            'youtube' => 'https://www.youtube-nocookie.com/embed/'.$id.'?'.http_build_query([
                'autoplay' => 1, 'mute' => 1, 'playsinline' => 1, 'loop' => 1, 'playlist' => $id, 'rel' => 0, 'enablejsapi' => 1,
            ]),
            'tiktok' => 'https://www.tiktok.com/player/v1/'.$id.'?autoplay=1&muted=1&loop=1&rel=0',
            'facebook' => 'https://www.facebook.com/plugins/video.php?'.http_build_query([
                'href' => $url, 'show_text' => 'false', 'autoplay' => 'true', 'mute' => 1,
            ]),
            'instagram' => 'https://www.instagram.com/reel/'.$id.'/embed/',
            'x' => 'https://platform.twitter.com/embed/Tweet.html?dnt=true&id='.$id,
        };
    }

    private static function make(string $platform, string $id, string $url): array
    {
        return ['platform' => $platform, 'id' => $id, 'url' => $url];
    }
}
