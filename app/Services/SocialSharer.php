<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/** Yazıları Ografi'nin Facebook sayfasında ve X hesabında paylaşır. Facebook anahtarı .env dosyasında, X anahtarları şifreli tablodadır. */
class SocialSharer
{
    private const X_LIMIT = 280;

    private const X_LINK_LENGTH = 23;

    public function __construct(private readonly XAccount $xAccount) {}

    /** @return list<string> Anahtarları eksiksiz girilmiş ağlar. */
    public function networks(): array
    {
        $facebook = config('services.social.facebook');

        return array_values(array_filter([
            filled($facebook['page_id']) && filled($facebook['page_token']) ? 'facebook' : null,
            $this->xAccount->connected() ? 'x' : null,
        ]));
    }

    public function share(string $network, Post $post): Response
    {
        return $network === 'facebook' ? $this->facebook($post) : $this->x($post);
    }

    /** Hiçbir şey paylaşmadan bağlı hesabın adını okur. */
    public function account(string $network): Response
    {
        if ($network === 'facebook') {
            return $this->client()->withToken(config('services.social.facebook.page_token'))
                ->get($this->graph(''), ['fields' => 'name,access_token']);
        }

        return $this->client()->withToken($this->xAccount->accessToken())->get('https://api.x.com/2/users/me');
    }

    public function xText(Post $post): string
    {
        $room = self::X_LIMIT - self::X_LINK_LENGTH - 2;
        $text = $this->plain($post->title);
        $summary = $this->summary($post);
        if ($summary !== '' && $this->weight($text."\n\n".$summary) <= $room) $text .= "\n\n".$summary;
        while ($this->weight($text) > $room) $text = rtrim(Str::substr($text, 0, -2)).'…';

        return $text."\n\n".route('posts.show', $post);
    }

    private function facebook(Post $post): Response
    {
        $message = trim($this->plain($post->title)."\n\n".$this->summary($post));

        return $this->client()->withToken($this->pageToken())->asForm()
            ->post($this->graph('/feed'), ['message' => $message, 'link' => route('posts.show', $post)]);
    }

    private function x(Post $post): Response
    {
        return $this->client()->withToken($this->xAccount->accessToken())
            ->post('https://api.x.com/2/tweets', ['text' => $this->xText($post)]);
    }

    /** Sayfa adına yalnız sayfa anahtarı paylaşabilir; girilen sistem kullanıcısı anahtarıyla o alınır. */
    private function pageToken(): string
    {
        try {
            $response = $this->account('facebook');
        } catch (ConnectionException) {
            throw new RuntimeException('Facebook ile bağlantı kurulamadı.');
        }
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            $reason = $response->json('error.message');
            throw new RuntimeException('Facebook sayfa anahtarı alınamadı: HTTP '.$response->status().(is_string($reason) ? ' '.$reason : ''));
        }

        return $token;
    }

    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::acceptJson()->connectTimeout(10)->timeout(30);
    }

    private function graph(string $path): string
    {
        return 'https://graph.facebook.com/'.config('services.facebook.graph_version').'/'
            .rawurlencode((string) config('services.social.facebook.page_id')).$path;
    }

    private function summary(Post $post): string
    {
        return $this->plain((string) ($post->meta_description ?: Str::limit($this->plain((string) $post->excerpt), 160, '…')));
    }

    private function plain(string $text): string
    {
        return Str::squish(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** X; Latin harfleri 1, emoji ve diğer yazı sistemlerini 2 karakter sayar. */
    private function weight(string $text): int
    {
        return array_sum(array_map(function (string $char): int {
            $code = mb_ord($char, 'UTF-8');

            return $code <= 0x10FF || ($code >= 0x2000 && $code <= 0x200D)
                || ($code >= 0x2010 && $code <= 0x201F) || ($code >= 0x2032 && $code <= 0x2037) ? 1 : 2;
        }, mb_str_split($text)));
    }
}
