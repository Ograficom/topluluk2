<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacebookLoginTest extends TestCase
{
    use RefreshDatabase;

    private function enableFacebook(): void
    {
        $settings = SiteSetting::current() ?? new SiteSetting;
        $settings->id = 1;
        $settings->forceFill([
            'facebook_login_enabled' => true,
            'facebook_client_id' => '123456',
            'facebook_client_secret' => 'gizli',
        ])->save();
    }

    public function test_kapaliyken_facebook_girisi_kullanilamaz(): void
    {
        $this->get(route('oauth.redirect', ['provider' => 'facebook']))->assertRedirect(route('login'));
    }

    public function test_facebook_izin_ekranina_yonlendirir(): void
    {
        $this->enableFacebook();

        $response = $this->get(route('oauth.redirect', ['provider' => 'facebook']));

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://www.facebook.com/', $location);
        $this->assertStringContainsString('client_id=123456', $location);
        $this->assertStringContainsString('scope=email%2Cpublic_profile', $location);
        $this->assertStringContainsString(urlencode(route('oauth.callback', ['provider' => 'facebook'])), $location);
    }

    public function test_facebook_ile_yeni_hesap_acilir(): void
    {
        $this->enableFacebook();
        Http::fake([
            'graph.facebook.com/*/oauth/access_token*' => Http::response(['access_token' => 'tok']),
            'graph.facebook.com/*/me*' => Http::response([
                'id' => '998877', 'name' => 'Ayşe Yılmaz', 'email' => 'ayse@example.com',
                'picture' => ['data' => ['url' => 'https://example.com/a.jpg', 'is_silhouette' => false]],
            ]),
        ]);

        $this->withSession(['oauth_state_facebook' => 'durum'])
            ->get(route('oauth.callback', ['provider' => 'facebook', 'state' => 'durum', 'code' => 'kod']))
            ->assertRedirect();

        $user = User::query()->where('email', 'ayse@example.com')->first();
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(SocialAccount::query()->where('provider', 'facebook')->where('provider_user_id', '998877')->where('user_id', $user->id)->exists());
    }

    public function test_eposta_paylasilmazsa_hesap_acilmaz(): void
    {
        $this->enableFacebook();
        Http::fake([
            'graph.facebook.com/*/oauth/access_token*' => Http::response(['access_token' => 'tok']),
            'graph.facebook.com/*/me*' => Http::response(['id' => '1', 'name' => 'X']),
        ]);

        $this->withSession(['oauth_state_facebook' => 'durum'])
            ->get(route('oauth.callback', ['provider' => 'facebook', 'state' => 'durum', 'code' => 'kod']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('social');

        $this->assertGuest();
    }

    private function signedRequest(string $userId, string $secret = 'gizli'): string
    {
        $b64 = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $payload = $b64(json_encode(['algorithm' => 'HMAC-SHA256', 'user_id' => $userId, 'issued_at' => time()]));

        return $b64(hash_hmac('sha256', $payload, $secret, true)).'.'.$payload;
    }

    private function linkedFacebookAccount(): SocialAccount
    {
        $user = User::factory()->create();

        return SocialAccount::create(['user_id' => $user->id, 'provider' => 'facebook', 'provider_user_id' => '555', 'provider_email' => 'x@example.com']);
    }

    public function test_yetkiyi_kaldir_baglantiyi_siler(): void
    {
        $this->enableFacebook();
        $account = $this->linkedFacebookAccount();

        $this->post(route('oauth.facebook.deauthorize'), ['signed_request' => $this->signedRequest('555')])->assertNoContent();

        $this->assertModelMissing($account);
    }

    public function test_sahte_imza_reddedilir(): void
    {
        $this->enableFacebook();
        $account = $this->linkedFacebookAccount();

        $this->post(route('oauth.facebook.deauthorize'), ['signed_request' => $this->signedRequest('555', 'yanlis')])->assertStatus(400);
        $this->post(route('oauth.facebook.data-deletion'), ['signed_request' => 'bozuk'])->assertStatus(400);

        $this->assertModelExists($account);
    }

    public function test_veri_silme_onay_kodu_doner(): void
    {
        $this->enableFacebook();
        $account = $this->linkedFacebookAccount();

        $response = $this->post(route('oauth.facebook.data-deletion'), ['signed_request' => $this->signedRequest('555')])
            ->assertOk()
            ->assertJsonStructure(['url', 'confirmation_code']);

        $this->assertModelMissing($account);
        $this->get($response->json('url'))->assertOk()->assertSee($response->json('confirmation_code'));
    }

    public function test_veri_silme_talimatlari_sayfasi_acilir(): void
    {
        $this->get(route('pages.show', 'facebook-veri-silme'))->assertOk()->assertSee('Uygulamalar ve internet siteleri');
    }
}
