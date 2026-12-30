<?php

namespace App\Services;

use App\Models\SocialToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/** X hesabını OAuth 2.0 (PKCE) ile bağlar ve iki saatlik erişim anahtarını yeniler. */
class XAccount
{
    private const TOKEN_URL = 'https://api.x.com/2/oauth2/token';

    private const SCOPES = 'tweet.read tweet.write users.read offline.access';

    public function configured(): bool
    {
        return filled(config('services.social.x.client_id')) && filled(config('services.social.x.client_secret'));
    }

    public function connected(): bool
    {
        return $this->configured() && Schema::hasTable('social_tokens')
            && filled(SocialToken::query()->where('network', 'x')->value('refresh_token'));
    }

    public function callbackUrl(): string
    {
        return rtrim((string) config('app.url'), '/').route('social.x.callback', [], false);
    }

    /** Sunucudan başlatılan, 15 dakika geçerli ve tek kullanımlık bağlantı adresi. */
    public function authorizeUrl(): string
    {
        $state = Str::random(48);
        $verifier = Str::random(64);
        SocialToken::query()->updateOrCreate(['network' => 'x'], [
            'state' => hash('sha256', $state), 'verifier' => $verifier, 'state_expires_at' => now()->addMinutes(15),
        ]);

        return 'https://x.com/i/oauth2/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.social.x.client_id'),
            'redirect_uri' => $this->callbackUrl(),
            'scope' => self::SCOPES,
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return bool Bağlantı isteği sunucudan başlatılmış ve süresi dolmamışsa true. */
    public function validState(string $state): bool
    {
        return $state !== '' && $this->configured() && Schema::hasTable('social_tokens')
            && SocialToken::query()->where('network', 'x')->where('state', hash('sha256', $state))
                ->where('state_expires_at', '>', now())->exists();
    }

    public function connect(string $state, string $code): void
    {
        $row = SocialToken::query()->where('network', 'x')->firstOrFail();
        // Aynı bağlantı ikinci kez kullanılamasın.
        $claimed = SocialToken::query()->whereKey($row->id)->where('state', hash('sha256', $state))
            ->update(['state' => null, 'state_expires_at' => null]);
        if (! $claimed) throw new RuntimeException('Bağlantı isteği kullanılmış.');

        $this->store($row->fresh(), $this->request([
            'grant_type' => 'authorization_code', 'code' => $code,
            'redirect_uri' => $this->callbackUrl(), 'code_verifier' => $row->verifier,
        ]));
    }

    public function accessToken(): string
    {
        // Yenileme anahtarı tek kullanımlıktır; iki işlem aynı anda yenilemesin.
        return DB::transaction(function (): string {
            $row = SocialToken::query()->where('network', 'x')->lockForUpdate()->first();
            if (! $row || blank($row->refresh_token)) throw new RuntimeException('X hesabı bağlı değil.');
            if (filled($row->access_token) && $row->expires_at?->gt(now()->addMinutes(5))) return $row->access_token;

            $this->store($row, $this->request(['grant_type' => 'refresh_token', 'refresh_token' => $row->refresh_token]));

            return $row->access_token;
        });
    }

    private function request(array $data): Response
    {
        try {
            $response = Http::acceptJson()->asForm()->connectTimeout(10)->timeout(30)
                ->withBasicAuth((string) config('services.social.x.client_id'), (string) config('services.social.x.client_secret'))
                ->post(self::TOKEN_URL, $data);
        } catch (ConnectionException) {
            throw new RuntimeException('X ile bağlantı kurulamadı.');
        }
        if (! $response->successful() || blank($response->json('access_token')) || blank($response->json('refresh_token'))) {
            $reason = $response->json('error_description') ?? $response->json('error');
            throw new RuntimeException('X anahtar vermedi: HTTP '.$response->status().(is_string($reason) ? ' '.$reason : ''));
        }

        return $response;
    }

    private function store(SocialToken $row, Response $response): void
    {
        $row->update([
            'access_token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token'),
            'expires_at' => now()->addSeconds((int) ($response->json('expires_in') ?: 7200)),
            'verifier' => null,
        ]);
    }
}
