<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Yazıları Ografi'nin Facebook sayfasında ve X hesabında paylaşır. Anahtarlar yalnız sunucudaki .env dosyasındadır. */
class SocialSharer
{
    private const X_LIMIT = 280;

    private const X_LINK_LENGTH = 23;

    /** @return list<string> Anahtarları eksiksiz girilmiş ağlar. */
    public function networks(): array
    {
        $facebook = config('services.social.facebook');
        $x = config('services.social.x');

        return array_values(array_filter([
            filled($facebook['page_id']) && filled($facebook['page_token']) ? 'facebook' : null,
            filled($x['key']) && filled($x['secret']) && filled($x['token']) && filled($x['token_secret']) ? 'x' : null,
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
                ->get($this->graph(''), ['fields' => 'name']);
        }
        $url = 'https://api.x.com/2/users/me';

        return $this->client()->withHeaders(['Authorization' => $this->oauth('GET', $url)])->get($url);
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

        return $this->client()->withToken(config('services.social.facebook.page_token'))->asForm()
            ->post($this->graph('/feed'), ['message' => $message, 'link' => route('posts.show', $post)]);
    }

    private function x(Post $post): Response
    {
        $url = 'https://api.x.com/2/tweets';

        return $this->client()->withHeaders(['Authorization' => $this->oauth('POST', $url)])
            ->post($url, ['text' => $this->xText($post)]);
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

    /** OAuth 1.0a imzası; JSON gövde imzaya girmez. */
    private function oauth(string $method, string $url): string
    {
        $keys = config('services.social.x');
        $params = [
            'oauth_consumer_key' => $keys['key'],
            'oauth_nonce' => Str::random(32),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_timestamp' => (string) time(),
            'oauth_token' => $keys['token'],
            'oauth_version' => '1.0',
        ];
        ksort($params);
        $base = $method.'&'.rawurlencode($url).'&'.rawurlencode(http_build_query($params, '', '&', PHP_QUERY_RFC3986));
        $params['oauth_signature'] = base64_encode(hash_hmac('sha1', $base,
            rawurlencode($keys['secret']).'&'.rawurlencode($keys['token_secret']), true));

        return 'OAuth '.implode(', ', array_map(
            fn (string $name, string $value): string => $name.'="'.rawurlencode($value).'"', array_keys($params), $params));
    }
}
