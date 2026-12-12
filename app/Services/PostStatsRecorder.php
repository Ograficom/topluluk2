<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Yazar istatistikleri için günlük sayaçlar (post_daily_stats). Botlar ve yazarın kendi
 * ziyaretleri sayılmaz; bir hata yazının açılmasını asla engellemez.
 */
class PostStatsRecorder
{
    public const SOURCES = ['direct', 'search', 'social', 'internal', 'other'];

    private const SEARCH_HOSTS = ['google.', 'bing.', 'yandex.', 'duckduckgo.', 'yahoo.', 'ecosia.', 'baidu.', 'search.brave.', 'qwant.', 'startpage.', 'yaani.'];
    private const SOCIAL_HOSTS = ['facebook.', 'fb.', 'instagram.', 't.co', 'twitter.', 'x.com', 'linkedin.', 'lnkd.in', 'reddit.', 'whatsapp.', 'wa.me', 'telegram.', 't.me', 'youtube.', 'youtu.be', 'tiktok.', 'pinterest.', 'threads.', 'bsky.', 'mastodon.', 'eksisozluk.', 'discord.', 'vk.com'];

    public function recordView(Post $post, Request $request): void
    {
        try {
            if ($this->isBot($request) || ($request->user() && (int) $request->user()->id === (int) $post->user_id)) return;
            $this->bump($post->id, ['views', 'src_'.$this->source($request)]);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function recordRead(Post $post): void
    {
        try {
            $this->bump($post->id, ['completed_reads']);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function source(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));
        if ($host === '') {
            // Uygulama içi / PWA açılışları ve doğrudan girişler.
            return 'direct';
        }
        $own = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.|l\.|lm\.|mobile\.)/', '', $host) ?? $host;
        if ($host === $request->getHost() || ($own !== '' && ($host === preg_replace('/^www\./', '', $own)))) return 'internal';
        foreach (self::SEARCH_HOSTS as $needle) if (str_contains($host, $needle)) return 'search';
        foreach (self::SOCIAL_HOSTS as $needle) if ($host === $needle || str_starts_with($host, $needle) || str_contains($host, '.'.$needle)) return 'social';

        return 'other';
    }

    private function isBot(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|lighthouse|headless|curl|wget|python-requests|httpclient|monitor/i', $agent);
    }

    /** @param list<string> $columns */
    private function bump(int $postId, array $columns): void
    {
        $date = now()->toDateString();
        $increments = [];
        foreach ($columns as $column) $increments[$column] = DB::raw($column.' + 1');

        $updated = DB::table('post_daily_stats')->where('post_id', $postId)->where('date', $date)->update($increments);
        if ($updated > 0) return;

        $row = ['post_id' => $postId, 'date' => $date];
        foreach ($columns as $column) $row[$column] = 1;
        if (DB::table('post_daily_stats')->insertOrIgnore($row) === 0) {
            // Aynı anda gelen başka bir istek satırı oluşturdu: üstüne ekle.
            DB::table('post_daily_stats')->where('post_id', $postId)->where('date', $date)->update($increments);
        }
    }
}
