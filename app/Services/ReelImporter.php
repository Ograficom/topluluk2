<?php

namespace App\Services;

use App\Models\Reel;
use App\Models\ReelSource;
use App\Support\ReelLink;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Reels'i sosyal medya kanallarından çeker ve tek bağlantıyla ekler.
 * YouTube anahtarla ya da herkese açık akıştan okunur; ötekiler platformun resmî API'sini ve yöneticinin girdiği erişim anahtarını kullanır.
 */
class ReelImporter
{
    private const GRAPH = 'https://graph.facebook.com/v25.0/';
    private const INSTAGRAM = 'https://graph.instagram.com/v25.0/';
    // X her okunan gönderi için ücret alır; daha seyrek sorulur.
    private const X_INTERVAL_MINUTES = 55;

    public function addFromUrl(string $url, ?int $userId = null): Reel
    {
        $link = ReelLink::parse($this->expandShortLink(trim($url)));
        if ($link === null) {
            throw new RuntimeException('Bağlantı tanınmadı. YouTube, Instagram, Facebook, TikTok ya da X video bağlantısı girin.');
        }

        $reel = Reel::query()->firstOrNew(['platform' => $link['platform'], 'external_id' => $link['id']]);
        if (! $reel->exists) {
            $reel->fill(['url' => $link['url'], 'published_at' => now()] + $this->oembed($link));
        }
        // Kanaldan gelen video kanalın profiliyle görünür; elle eklenen, seçilen profille.
        if ($userId && ! $reel->reel_source_id) $reel->user_id = $userId;
        $reel->is_active = true;
        $reel->save();

        return $reel;
    }

    /** @return int Yeni eklenen reels sayısı. */
    public function fetchSource(ReelSource $source): int
    {
        $lock = Cache::lock('ografi.reels.source.'.$source->id, 300);
        if (! $lock->get()) return 0;

        try {
            $items = match ($source->platform) {
                'youtube' => $this->youtube($source),
                'instagram' => $this->instagram($source),
                'facebook' => $this->facebook($source),
                'tiktok' => $this->tiktok($source),
                'x' => $this->x($source),
                default => throw new RuntimeException('Bilinmeyen platform.'),
            };
            $created = 0;
            foreach ($items as $item) {
                $created += $this->store($source, $item) ? 1 : 0;
            }
            $source->forceFill(['last_fetched_at' => now(), 'last_error' => null])->save();

            return $created;
        } catch (Throwable $exception) {
            // Bağlantı hatası adresi de içerir; anahtar sızmasın diye yalnız kendi iletilerimiz gösterilir.
            $message = $exception instanceof RuntimeException && $exception::class === RuntimeException::class
                ? $exception->getMessage() : 'Platforma bağlanılamadı ya da yanıt okunamadı.';
            $source->forceFill(['last_fetched_at' => now(), 'last_error' => Str::limit($message, 1000)])->save();

            throw new RuntimeException($message);
        } finally {
            $lock->release();
        }
    }

    /** @return array{sources:int,items:int,errors:int} */
    public function fetchAll(): array
    {
        $result = ['sources' => 0, 'items' => 0, 'errors' => 0];
        foreach (ReelSource::query()->where('is_active', true)->orderBy('id')->get() as $source) {
            if ($source->needsTikTokLogin()) continue;
            if ($source->platform === 'x' && $source->last_fetched_at?->gt(now()->subMinutes(self::X_INTERVAL_MINUTES))) continue;
            $result['sources']++;
            try {
                $result['items'] += $this->fetchSource($source);
            } catch (Throwable $exception) {
                $result['errors']++;
                Log::warning('Reels source refresh failed', ['source_id' => $source->id, 'platform' => $source->platform, 'error' => $exception->getMessage()]);
            }
        }

        return $result;
    }

    /** Kanal adresinden ya da kullanıcı adından kaynağın anahtarını çıkarır. */
    public static function normalizeHandle(string $platform, string $input): ?string
    {
        $input = trim($input);
        if (preg_match('~^https?://~i', $input)) {
            $hosts = ['youtube' => ['youtube.com'], 'instagram' => ['instagram.com'], 'facebook' => ['facebook.com'], 'tiktok' => ['tiktok.com'], 'x' => ['x.com', 'twitter.com']];
            if (! in_array(ReelLink::host($input), $hosts[$platform] ?? [], true)) return null;
            parse_str((string) parse_url($input, PHP_URL_QUERY), $query);
            $segments = array_values(array_filter(explode('/', rawurldecode((string) parse_url($input, PHP_URL_PATH)))));
            $input = $segments[0] ?? '';
            if ($platform === 'youtube' && in_array($input, ['channel', 'c', 'user'], true)) {
                $input = $input === 'channel' ? ($segments[1] ?? '') : $input.'/'.($segments[1] ?? '');
            } elseif ($platform === 'facebook' && $input === 'profile.php') {
                $input = is_string($query['id'] ?? null) ? $query['id'] : '';
            }
        }
        if ($platform === 'youtube') {
            if (! preg_match('~\A(?:UC[\w-]{22}|(?:c|user)/[\p{L}\p{N}._-]{1,100})\z~u', $input)) $input = '@'.ltrim($input, '@');

            return preg_match('~\A(?:UC[\w-]{22}|(?:(?:c|user)/|@)[\p{L}\p{N}._·-]{1,100})\z~u', $input) ? $input : null;
        }
        $input = ltrim($input, '@');

        return preg_match('/\A[A-Za-z0-9._-]{1,100}\z/', $input) ? $input : null;
    }

    private function store(ReelSource $source, array $item): bool
    {
        $link = ReelLink::parse($item['url'] ?? null);
        if ($link === null || $link['platform'] !== $source->platform) return false;

        $reel = Reel::query()->firstOrNew(['platform' => $link['platform'], 'external_id' => $link['id']]);
        $isNew = ! $reel->exists;
        if ($isNew) {
            $reel->fill(['reel_source_id' => $source->id, 'url' => $link['url'], 'published_at' => $this->date($item['published_at'] ?? null)]);
        }
        // Gizlenen (is_active = false) içerik yeniden çekilince gizli kalır; süresi dolan adresler yenilenir.
        $reel->title = Str::limit($this->text($item['title'] ?? ''), 480) ?: $reel->title;
        $reel->author_name = Str::limit($this->text($item['author'] ?? ''), 250, '') ?: $reel->author_name;
        $reel->thumbnail_url = $this->httpsUrl($item['thumbnail'] ?? null) ?? $reel->thumbnail_url;
        $reel->video_url = $this->httpsUrl($item['video'] ?? null) ?? $reel->video_url;
        $reel->save();

        return $isNew;
    }

    /* ---------- YouTube: kanalın Shorts akışı. Anahtar varsa resmî API, yoksa sık kesilen herkese açık akış ---------- */
    private function youtube(ReelSource $source): array
    {
        if (blank($source->external_id)) {
            $source->external_id = filled($source->access_token) && ! str_starts_with($source->handle, 'UC')
                ? $this->youtubeApiChannelId($source) : $this->youtubeChannelId($source->handle);
        }
        if (filled($source->access_token)) return $this->youtubeApi($source);

        // UC… kanalının Shorts listesi UUSH… kimliğiyle yayınlanır.
        for ($attempt = 1; ; $attempt++) {
            $response = $this->http()->get('https://www.youtube.com/feeds/videos.xml', ['playlist_id' => 'UUSH'.substr($source->external_id, 2)]);
            if ($response->successful()) break;
            if ($attempt === 3) {
                throw new RuntimeException('YouTube\'un anahtarsız akışı şu an yanıt vermiyor (HTTP '.$response->status().'). 15 dakikada bir yeniden denenecek. Kesintisiz çalışması için YouTube API anahtarı girin.'
                    .($response->status() === 404 ? ' Kanalda hiç Shorts yoksa da bu hata görünür.' : ''));
            }
            Sleep::for($attempt)->seconds();
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($response->body(), \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (! $xml instanceof \SimpleXMLElement) throw new RuntimeException('YouTube akışı okunamadı.');

        $items = [];
        foreach ($xml->entry as $entry) {
            $id = (string) $entry->children('http://www.youtube.com/xml/schemas/2015')->videoId;
            $items[] = [
                'url' => 'https://www.youtube.com/shorts/'.$id,
                'title' => (string) $entry->title,
                'author' => (string) $entry->author->name,
                'thumbnail' => 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg',
                'published_at' => (string) $entry->published,
            ];
        }

        return $items;
    }

    private function youtubeApi(ReelSource $source): array
    {
        $data = $this->youtubeGet($source, 'playlistItems', ['part' => 'snippet,contentDetails', 'playlistId' => 'UUSH'.substr($source->external_id, 2), 'maxResults' => 15]);

        return array_map(fn (array $item) => [
            'url' => 'https://www.youtube.com/shorts/'.data_get($item, 'contentDetails.videoId', ''),
            'title' => data_get($item, 'snippet.title'),
            'author' => data_get($item, 'snippet.videoOwnerChannelTitle') ?? data_get($item, 'snippet.channelTitle'),
            'thumbnail' => data_get($item, 'snippet.thumbnails.high.url'),
            'published_at' => data_get($item, 'contentDetails.videoPublishedAt'),
        ], $data['items'] ?? []);
    }

    private function youtubeApiChannelId(ReelSource $source): string
    {
        // Eski /c/ adresleri API'de aranamaz; onların kimliği kanal sayfasından okunur.
        if (str_starts_with($source->handle, 'c/')) return $this->youtubeChannelId($source->handle);
        $query = str_starts_with($source->handle, 'user/') ? ['forUsername' => substr($source->handle, 5)] : ['forHandle' => $source->handle];

        return $this->youtubeGet($source, 'channels', ['part' => 'id'] + $query)['items'][0]['id']
            ?? throw new RuntimeException('YouTube kanalı bulunamadı. Kanal adresini kontrol edin.');
    }

    private function youtubeGet(ReelSource $source, string $path, array $query): array
    {
        $response = $this->http()->withHeaders(['X-Goog-Api-Key' => $this->token($source)])->get('https://www.googleapis.com/youtube/v3/'.$path, $query);
        if ($response->status() === 404) throw new RuntimeException('Bu kanalda Shorts bulunamadı.');
        if (! $response->successful()) throw new RuntimeException('YouTube API: '.Str::limit($this->text(strip_tags((string) $response->json('error.message'))) ?: 'HTTP '.$response->status(), 300));

        return $response->json() ?? [];
    }

    private function youtubeChannelId(string $handle): string
    {
        if (preg_match('/\AUC[\w-]{22}\z/', $handle)) return $handle;

        $url = 'https://www.youtube.com/'.str_replace('%40', '@', implode('/', array_map('rawurlencode', explode('/', $handle))));
        for ($step = 0; $step < 4; $step++) {
            // Avrupa'daki sunuculara YouTube önce çerez onayı sayfası açar. SOCS=CAI, isteğe bağlı çerezleri reddeden tercihtir.
            $response = $this->http()->withHeaders(['Accept-Language' => 'tr,en;q=0.8', 'Cookie' => 'SOCS=CAI'])->get($url);
            if (! $response->redirect()) break;
            $location = (string) $response->header('Location');
            if (str_starts_with($location, '/') && ! str_starts_with($location, '//')) $location = 'https://www.youtube.com'.$location;
            if (! str_starts_with($location, 'https://www.youtube.com/')) break;
            $url = $location;
        }
        if ($response->status() === 404) throw new RuntimeException('YouTube kanalı bulunamadı. Kanal adresini kontrol edin.');
        // Sayfada önerilen başka kanalların kimlikleri de geçer; yalnız kanalın kendisini anlatan alanlara bakılır.
        foreach ([
            '~"externalId":"(UC[\w-]{22})"~',
            '~<link[^>]+rel="canonical"[^>]+/channel/(UC[\w-]{22})"~',
            '~<meta[^>]+property="og:url"[^>]+/channel/(UC[\w-]{22})"~',
            '~<meta[^>]+itemprop="(?:identifier|channelId)"[^>]+content="(UC[\w-]{22})"~',
            '~feeds/videos\.xml\?channel_id=(UC[\w-]{22})~',
        ] as $pattern) {
            if (preg_match($pattern, $response->body(), $match)) return $match[1];
        }

        throw new RuntimeException('YouTube, kanal kimliğini sunucuya vermedi (HTTP '.$response->status().'). YouTube API anahtarını ya da kanal kimliğini (UC…) aşağıya girin.');
    }

    /* ---------- Instagram: işletme/içerik üreticisi hesapları (Graph API) ---------- */
    private function instagram(ReelSource $source): array
    {
        $token = $this->token($source);
        $fields = 'caption,media_type,media_url,permalink,timestamp';

        if (str_starts_with($token, 'IG')) {
            // Instagram ile giriş anahtarı yalnız kendi hesabını okur; 60 günlük anahtar dolmadan yenilenir.
            $token = $this->refreshInstagramToken($source, $token);
            $me = $this->graph(self::INSTAGRAM, 'me', $token, ['fields' => 'username']);
            if (strcasecmp((string) ($me['username'] ?? ''), $source->handle) !== 0) {
                throw new RuntimeException('Bu Instagram anahtarı @'.($me['username'] ?? '?').' hesabına ait. Başka hesaplar için Facebook ile giriş anahtarı gerekir.');
            }
            $media = $this->graph(self::INSTAGRAM, 'me/media', $token, ['fields' => $fields.',thumbnail_url', 'limit' => 25])['data'] ?? [];
        } else {
            // Meta'nın "Birleşik giriş" anahtarında hesaplar doğrudan anahtara bağlıdır; Facebook ile giriş anahtarında sayfaların altındadır.
            $assigned = $this->http()->withToken($token)->get(self::GRAPH.'me/assigned_instagram_accounts', ['fields' => 'id,username', 'limit' => 100]);
            $accounts = collect($assigned->successful() ? $assigned->json('data') : [])->filter(fn ($account) => filled($account['id'] ?? null))->values();
            if ($accounts->isEmpty()) {
                $accounts = collect($this->graph(self::GRAPH, 'me/accounts', $token, ['fields' => 'instagram_business_account{id,username}', 'limit' => 100])['data'] ?? [])
                    ->pluck('instagram_business_account')->filter()->values();
            }
            if ($accounts->isEmpty()) throw new RuntimeException('Bu anahtara bağlı bir Instagram işletme hesabı bulunamadı.');
            $own = $accounts->first(fn ($account) => strcasecmp((string) ($account['username'] ?? ''), $source->handle) === 0);
            if ($own) {
                $media = $this->graph(self::GRAPH, $own['id'].'/media', $token, ['fields' => $fields.',thumbnail_url', 'limit' => 25])['data'] ?? [];
            } else {
                try {
                    $media = data_get($this->graph(self::GRAPH, $accounts[0]['id'], $token, [
                        'fields' => 'business_discovery.username('.$source->handle.'){media.limit(25){'.$fields.'}}',
                    ]), 'business_discovery.media.data', []);
                } catch (RuntimeException $exception) {
                    $names = $accounts->pluck('username')->filter()->map(fn ($name) => '@'.$name)->implode(', ');
                    throw new RuntimeException('Bu anahtar '.($names ?: 'başka bir hesap').' için verilmiş, @'.$source->handle.' hesabını okuyamıyor. Kanalı silip anahtarın ait olduğu kullanıcı adıyla ekleyin. ('.$exception->getMessage().')');
                }
            }
        }

        return collect($media)->where('media_type', 'VIDEO')->map(fn (array $item) => [
            'url' => $item['permalink'] ?? '',
            'title' => $item['caption'] ?? '',
            'author' => '@'.$source->handle,
            'thumbnail' => $item['thumbnail_url'] ?? null,
            'video' => $item['media_url'] ?? null,
            'published_at' => $item['timestamp'] ?? null,
        ])->all();
    }

    private function refreshInstagramToken(ReelSource $source, string $token): string
    {
        if ($source->token_expires_at?->gt(now()->addDays(30))) return $token;
        try {
            $data = $this->http()->get('https://graph.instagram.com/refresh_access_token', ['grant_type' => 'ig_refresh_token', 'access_token' => $token])->json();
        } catch (Throwable) {
            return $token;
        }
        if (! is_string($data['access_token'] ?? null)) return $token; // 24 saatten yeni anahtar yenilenmez; sonra yeniden denenir.
        $source->forceFill(['access_token' => $data['access_token'], 'token_expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 0))])->save();

        return $data['access_token'];
    }

    /* ---------- Facebook: yönetilen sayfanın reels'leri ---------- */
    private function facebook(ReelSource $source): array
    {
        $token = $this->token($source);
        $node = 'me';
        $name = $source->handle;
        // Kullanıcı anahtarı verildiyse sayfanın kendi anahtarına geçilir; sayfa anahtarında bu uç hata verir.
        $pages = $this->http()->withToken($token)->get(self::GRAPH.'me/accounts', ['fields' => 'id,username,name,access_token', 'limit' => 100]);
        if ($pages->successful()) {
            $page = collect($pages->json('data') ?? [])->first(fn ($page) => in_array(Str::lower($source->handle), [Str::lower((string) ($page['username'] ?? '')), (string) $page['id']], true));
            if (! $page || blank($page['access_token'] ?? null)) throw new RuntimeException('Bu anahtarın yönettiği sayfalar arasında "'.$source->handle.'" yok.');
            [$node, $token, $name] = [$page['id'], $page['access_token'], $page['name'] ?? $name];
        }
        $reels = $this->graph(self::GRAPH, $node.'/video_reels', $token, ['fields' => 'id,description,created_time,picture,source', 'limit' => 25])['data'] ?? [];

        return array_map(fn (array $item) => [
            'url' => 'https://www.facebook.com/reel/'.($item['id'] ?? ''),
            'title' => $item['description'] ?? '',
            'author' => $name,
            'thumbnail' => $item['picture'] ?? null,
            'video' => $item['source'] ?? null,
            'published_at' => $item['created_time'] ?? null,
        ], $reels);
    }

    /* ---------- TikTok: uygulamaya izin veren hesabın videoları (Display API) ---------- */
    public function tiktokAuthorize(ReelSource $source, string $code, string $redirectUri): void
    {
        $this->tiktokToken($source, ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $redirectUri]);
    }

    private function tiktok(ReelSource $source): array
    {
        if ($source->needsTikTokLogin()) throw new RuntimeException('Önce "TikTok hesabını bağla" düğmesiyle hesaba izin verin.');
        if (blank($source->access_token) || ! $source->token_expires_at?->gt(now()->addMinutes(5))) {
            $this->tiktokToken($source, ['grant_type' => 'refresh_token', 'refresh_token' => $source->refresh_token]);
        }
        $response = $this->http()->withToken($source->access_token)
            ->withQueryParameters(['fields' => 'id,title,video_description,cover_image_url,create_time'])
            ->post('https://open.tiktokapis.com/v2/video/list/', ['max_count' => 20]);
        if (! $response->successful()) throw new RuntimeException('TikTok: '.Str::limit((string) ($response->json('error.message') ?: 'HTTP '.$response->status()), 300));

        return array_map(fn (array $item) => [
            'url' => 'https://www.tiktok.com/@'.$source->handle.'/video/'.($item['id'] ?? ''),
            'title' => ($item['title'] ?? '') ?: ($item['video_description'] ?? ''),
            'author' => '@'.$source->handle,
            'thumbnail' => $item['cover_image_url'] ?? null,
            'published_at' => $item['create_time'] ?? null,
        ], $response->json('data.videos') ?? []);
    }

    private function tiktokToken(ReelSource $source, array $grant): void
    {
        $response = $this->http()->asForm()->post('https://open.tiktokapis.com/v2/oauth/token/', $grant + ['client_key' => $source->client_key, 'client_secret' => $source->client_secret]);
        if (! is_string($response->json('access_token'))) {
            throw new RuntimeException('TikTok izni alınamadı: '.Str::limit((string) ($response->json('error_description') ?: 'HTTP '.$response->status()), 300));
        }
        $source->forceFill([
            'access_token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token') ?: $source->refresh_token,
            'token_expires_at' => now()->addSeconds((int) $response->json('expires_in')),
        ])->save();
    }

    /* ---------- X: hesabın videolu gönderileri (ücretli API) ---------- */
    private function x(ReelSource $source): array
    {
        $token = $this->token($source);
        if (blank($source->external_id)) {
            $source->external_id = $this->xGet($token, 'users/by/username/'.$source->handle)['data']['id'] ?? null;
            if (blank($source->external_id)) throw new RuntimeException('X hesabı bulunamadı.');
            $source->save();
        }
        $data = $this->xGet($token, 'users/'.$source->external_id.'/tweets', array_filter([
            'exclude' => 'replies,retweets', 'max_results' => 20, 'since_id' => $source->cursor,
            'tweet.fields' => 'created_at,attachments', 'expansions' => 'attachments.media_keys', 'media.fields' => 'type,variants,preview_image_url',
        ]));
        if (filled($data['meta']['newest_id'] ?? null)) $source->cursor = $data['meta']['newest_id'];
        $media = collect($data['includes']['media'] ?? [])->where('type', 'video')->keyBy('media_key');

        $items = [];
        foreach ($data['data'] ?? [] as $post) {
            $video = collect($post['attachments']['media_keys'] ?? [])->map(fn ($key) => $media->get($key))->filter()->first();
            if (! $video) continue;
            $variants = collect($video['variants'] ?? [])->where('content_type', 'video/mp4')->sortByDesc('bit_rate');
            $items[] = [
                'url' => 'https://x.com/i/status/'.$post['id'],
                'title' => preg_replace('~\s*https://t\.co/\w+~', '', (string) ($post['text'] ?? '')),
                'author' => '@'.$source->handle,
                'thumbnail' => $video['preview_image_url'] ?? null,
                'video' => ($variants->first(fn ($variant) => ($variant['bit_rate'] ?? 0) <= 2_500_000) ?? $variants->last())['url'] ?? null,
                'published_at' => $post['created_at'] ?? null,
            ];
        }

        return $items;
    }

    private function xGet(string $token, string $path, array $query = []): array
    {
        $response = $this->http()->withToken($token)->get('https://api.x.com/2/'.$path, $query);
        if ($response->status() === 402) throw new RuntimeException('X: hesapta API kredisi yok. X geliştirici panelinden kredi yükleyin.');
        if (! $response->successful()) throw new RuntimeException('X: '.Str::limit((string) ($response->json('detail') ?: $response->json('title') ?: 'HTTP '.$response->status()), 300));

        return $response->json() ?? [];
    }

    /* ---------- ortak ---------- */
    private function graph(string $base, string $path, string $token, array $query): array
    {
        $response = $this->http()->withToken($token)->get($base.$path, $query);
        if (! $response->successful()) throw new RuntimeException('Meta: '.Str::limit((string) ($response->json('error.message') ?: 'HTTP '.$response->status()), 300));

        return $response->json() ?? [];
    }

    private function token(ReelSource $source): string
    {
        return trim((string) $source->access_token) ?: throw new RuntimeException('Bu kaynak için erişim anahtarı girilmemiş.');
    }

    /** Başlık ve kapak isteğe bağlıdır; alınamazsa reels yine eklenir. */
    private function oembed(array $link): array
    {
        $endpoint = ['youtube' => 'https://www.youtube.com/oembed', 'tiktok' => 'https://www.tiktok.com/oembed'][$link['platform']] ?? null;
        $data = [];
        if ($endpoint) {
            try {
                $response = $this->http(8)->get($endpoint, ['url' => $link['url'], 'format' => 'json']);
                $data = $response->successful() ? (array) $response->json() : [];
            } catch (Throwable) {
                // bağlantı kurulamadı
            }
        }

        return [
            'title' => Str::limit($this->text($data['title'] ?? ''), 480) ?: null,
            'author_name' => Str::limit($this->text($data['author_name'] ?? ''), 250, '') ?: null,
            'thumbnail_url' => $this->httpsUrl($data['thumbnail_url'] ?? null) ?? ($link['platform'] === 'youtube' ? 'https://i.ytimg.com/vi/'.$link['id'].'/hqdefault.jpg' : null),
        ];
    }

    private function expandShortLink(string $url): string
    {
        // Yönlendirme elle izlenir; her adım yalnız izin verilen platform alan adlarında kalır.
        for ($step = 0; $step < 4 && ReelLink::parse($url) === null && ReelLink::isShort($url); $step++) {
            try {
                $location = $this->http(8)->get($url)->header('Location');
            } catch (Throwable) {
                break;
            }
            if (str_starts_with($location, '/') && ! str_starts_with($location, '//')) $location = 'https://'.parse_url($url, PHP_URL_HOST).$location;
            if (ReelLink::host($location) === null) break;
            $url = $location;
        }

        return $url;
    }

    private function http(int $timeout = 20): PendingRequest
    {
        return Http::connectTimeout(7)->timeout($timeout)->withOptions(['allow_redirects' => false])
            ->withUserAgent('Mozilla/5.0 (compatible; OgraFiReels/1.0; +https://ografi.com)');
    }

    private function date(mixed $value): Carbon
    {
        try {
            $date = is_numeric($value) ? Carbon::createFromTimestamp((int) $value) : Carbon::parse($value ?: 'now');
        } catch (Throwable) {
            return now();
        }

        return $date->isFuture() ? now() : $date->setTimezone(config('app.timezone'));
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', $value)) : '';
    }

    private function httpsUrl(mixed $value): ?string
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_URL) && str_starts_with($value, 'https://') ? $value : null;
    }
}
