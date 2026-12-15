<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Models\SocialAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Meta'nın sunucudan sunucuya geri çağrıları (developers.facebook.com > Uygulama > Facebook Girişi):
 *  - Yetkiyi Kaldır geri çağırma URL'si: kullanıcı Ografi uygulamasını Facebook'tan kaldırınca Facebook bağlantısı silinir.
 *  - Veri Silme İsteği URL'si: kullanıcı verisinin silinmesini isteyince Facebook bağlantısı silinir, onay kodu döner.
 * İkisi de Meta'nın App Secret ile imzaladığı signed_request alanıyla doğrulanır.
 */
class FacebookCallbackController extends Controller
{
    public function deauthorize(Request $request): Response
    {
        $facebookUserId = $this->verifiedUserId($request);
        abort_if($facebookUserId === null, 400);

        $this->removeFacebookLink($facebookUserId);

        return response()->noContent();
    }

    public function dataDeletion(Request $request): JsonResponse
    {
        $facebookUserId = $this->verifiedUserId($request);
        abort_if($facebookUserId === null, 400);

        $this->removeFacebookLink($facebookUserId);

        $code = Str::lower(Str::random(20));

        return response()->json([
            'url' => route('oauth.facebook.deletion-status', ['code' => $code]),
            'confirmation_code' => $code,
        ]);
    }

    public function deletionStatus(string $code): Response
    {
        abort_unless(preg_match('/\A[a-z0-9]{20}\z/', $code) === 1, 404);

        return response(
            "Ografi - Facebook veri silme isteği\nOnay kodu: {$code}\nDurum: Tamamlandı. Facebook hesabınla Ografi arasındaki bağlantı ve Facebook'tan alınan bilgiler (Facebook kimliği, e-posta, profil fotoğrafı adresi) silindi.\n",
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Robots-Tag' => 'noindex'],
        );
    }

    private function removeFacebookLink(string $facebookUserId): void
    {
        SocialAccount::query()
            ->where('provider', 'facebook')
            ->where('provider_user_id', $facebookUserId)
            ->delete();
    }

    /** signed_request = base64url(imza).base64url(json); imza HMAC-SHA256(json kısmı, App Secret). */
    private function verifiedUserId(Request $request): ?string
    {
        $secret = (string) SiteSetting::current()?->facebook_client_secret;
        $signedRequest = (string) $request->input('signed_request', '');

        if ($secret === '' || substr_count($signedRequest, '.') !== 1) return null;

        [$encodedSignature, $payload] = explode('.', $signedRequest, 2);
        $signature = $this->base64UrlDecode($encodedSignature);
        $data = json_decode((string) $this->base64UrlDecode($payload), true);

        if (! is_string($signature) || ! is_array($data)) return null;
        if (strtoupper((string) ($data['algorithm'] ?? '')) !== 'HMAC-SHA256') return null;
        if (! hash_equals(hash_hmac('sha256', $payload, $secret, true), $signature)) return null;

        $userId = (string) ($data['user_id'] ?? '');

        return $userId !== '' ? $userId : null;
    }

    private function base64UrlDecode(string $value): string|false
    {
        return base64_decode(strtr($value, '-_', '+/'), true);
    }
}
