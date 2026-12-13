<?php

namespace Tests\Feature;

use App\Models\ProSubscription;
use App\Models\User;
use App\Models\WhatsAppOtpSetting;
use App\Services\WhatsApp\NetgsmWhatsAppClient;
use App\Services\WhatsApp\WhatsAppOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * WhatsApp OTP (NetGSM, 0850): şifremi unuttum ve Pro öncesi telefon doğrulama. NetGSM çağrıları Http::fake ile taklit edilir.
 */
class WhatsAppOtpTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $sentCodes = [];

    private ?array $netgsmResponse = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['redesign.enabled' => true, 'redesign.pro.prices' => ['monthly' => 49, 'yearly' => 490]]);

        Http::fake(function (HttpRequest $request) {
            $this->sentCodes[] = $request['components'][0]['parameters'][0]['text'];

            return Http::response($this->netgsmResponse ?? ['status' => true, 'data' => ['id' => 'wamid.TEST']], 200);
        });
    }

    private function enable(array $overrides = []): WhatsAppOtpSetting
    {
        $settings = WhatsAppOtpSetting::current();
        $settings->forceFill(array_merge([
            'enabled' => true,
            'username' => '8501234567',
            'password' => 'gizli-sifre',
            'from_number' => '908501234567',
        ], $overrides))->save();

        return $settings;
    }

    private function lastCode(): string
    {
        return end($this->sentCodes);
    }

    public function test_phone_normalization(): void
    {
        foreach (['0532 123 45 67', '532-123-4567', '+90 (532) 123 45 67', '905321234567'] as $input) {
            $this->assertSame('905321234567', WhatsAppOtp::normalizePhone($input), $input);
        }
        foreach (['0212 123 45 67', '12345', '', null, '90532123456'] as $input) {
            $this->assertNull(WhatsAppOtp::normalizePhone($input));
        }
        $this->assertSame('+90 532 *** ** 67', WhatsAppOtp::maskPhone('905321234567'));
    }

    public function test_client_sends_template_to_netgsm_with_basic_auth(): void
    {
        $this->enable();

        $id = app(NetgsmWhatsAppClient::class)->sendOtp('905321234567', '482910');

        $this->assertSame('wamid.TEST', $id);
        Http::assertSent(function (HttpRequest $request) {
            return $request->url() === 'https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp/messages/template'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('8501234567:gizli-sifre'))
                && $request['to'] === '905321234567'
                && $request['from'] === '908501234567'
                && $request['template'] === 'netgsm_verify_code'
                && $request['language'] === 'tr'
                && $request['components'][0]['parameters'][0]['text'] === '482910'
                && $request['components'][1]['sub_type'] === 'url';
        });
    }

    public function test_client_treats_netgsm_error_envelope_as_failure(): void
    {
        $this->enable();
        $this->netgsmResponse = ['status' => false, 'message' => 'Şablon bulunamadı'];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Şablon bulunamadı');
        app(NetgsmWhatsAppClient::class)->sendOtp('905321234567', '482910');
    }

    public function test_routes_are_hidden_while_disabled_and_email_flow_is_unchanged(): void
    {
        $this->get(route('password.whatsapp.request'))->assertNotFound();
        $this->get(route('password.request'))->assertOk()->assertDontSee('WhatsApp ile kod al');

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('settings.pro.subscribe'), ['plan' => 'monthly'])
            ->assertRedirect(route('settings.section', 'pro'));
        $this->assertSame(1, $user->proSubscriptions()->count());
        Http::assertNothingSent();
    }

    public function test_password_reset_with_whatsapp_code(): void
    {
        $this->enable();
        $user = User::factory()->create(['password' => Hash::make('eski-sifre-123456')]);
        $user->forceFill(['phone' => '905321234567', 'phone_verified_at' => now()])->save();

        $this->get(route('password.request'))->assertOk()->assertSee('WhatsApp ile kod al');
        $this->get(route('password.whatsapp.request'))->assertOk();

        $this->post(route('password.whatsapp.send'), ['phone' => '0532 123 45 67'])
            ->assertRedirect(route('password.whatsapp.code'));
        $this->assertCount(1, $this->sentCodes);
        $this->get(route('password.whatsapp.code'))->assertOk()->assertSee('+90 532 *** ** 67');

        // yanlış kod şifreyi değiştirmez
        $wrong = $this->lastCode() === '000000' ? '111111' : '000000';
        $this->post(route('password.whatsapp.reset'), ['code' => $wrong, 'password' => 'yeni-sifre-123456', 'password_confirmation' => 'yeni-sifre-123456'])
            ->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('eski-sifre-123456', $user->fresh()->password));

        $this->post(route('password.whatsapp.reset'), ['code' => $this->lastCode(), 'password' => 'yeni-sifre-123456', 'password_confirmation' => 'yeni-sifre-123456'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('yeni-sifre-123456', $user->fresh()->password));

        // kod tek kullanımlık
        $this->withSession(['wa_otp.reset_phone' => '905321234567'])
            ->post(route('password.whatsapp.reset'), ['code' => $this->lastCode(), 'password' => 'baska-sifre-123456', 'password_confirmation' => 'baska-sifre-123456'])
            ->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('yeni-sifre-123456', $user->fresh()->password));
    }

    public function test_unknown_or_unverified_number_gets_same_answer_without_sending(): void
    {
        $this->enable();
        $user = User::factory()->create();
        $user->forceFill(['phone' => '905329999999', 'phone_verified_at' => null])->save();

        foreach (['0532 000 00 00', '0532 999 99 99'] as $phone) {
            $this->post(route('password.whatsapp.send'), ['phone' => $phone])
                ->assertRedirect(route('password.whatsapp.code'))
                ->assertSessionHas('status');
        }
        Http::assertNothingSent();
    }

    public function test_wrong_attempts_and_resend_cooldown_are_limited(): void
    {
        $this->enable();
        $otp = app(WhatsAppOtp::class);
        $otp->send(WhatsAppOtp::PURPOSE_PHONE_VERIFY, '905321234567', ['user_id' => 1]);

        try {
            $otp->send(WhatsAppOtp::PURPOSE_PHONE_VERIFY, '905321234567');
            $this->fail('Bekleme süresi uygulanmadı.');
        } catch (\App\Services\WhatsApp\WhatsAppOtpException $e) {
            $this->assertStringContainsString('saniye bekle', $e->getMessage());
        }

        $code = $this->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < WhatsAppOtp::MAX_ATTEMPTS; $i++) {
            try {
                $otp->verify(WhatsAppOtp::PURPOSE_PHONE_VERIFY, '905321234567', $wrong);
            } catch (\App\Services\WhatsApp\WhatsAppOtpException) {
            }
        }

        // hak bitince doğru kod da geçmez
        $this->expectException(\App\Services\WhatsApp\WhatsAppOtpException::class);
        $otp->verify(WhatsAppOtp::PURPOSE_PHONE_VERIFY, '905321234567', $code);
    }

    public function test_pro_requires_verified_phone_when_enabled(): void
    {
        $this->enable();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('settings.section', 'pro'))->assertOk()
            ->assertSee('Telefon doğrulama')->assertSee('Önce telefonunu doğrula');

        $this->actingAs($user)->post(route('settings.pro.subscribe'), ['plan' => 'monthly'])
            ->assertRedirect(route('settings.section', 'pro').'#telefon')
            ->assertSessionHasErrors('phone');
        $this->actingAs($user)->get(route('pro.checkout.test', ['plan' => 'monthly']))
            ->assertRedirect(route('settings.section', 'pro').'#telefon');
        $this->assertSame(0, $user->proSubscriptions()->count());

        // numara başka hesapta doğrulanmışsa kod gönderilmez
        User::factory()->create()->forceFill(['phone' => '905320000000', 'phone_verified_at' => now()])->save();
        $this->actingAs($user)->post(route('settings.phone.send'), ['phone' => '0532 000 00 00'])->assertSessionHasErrors('phone');
        Http::assertNothingSent();

        $this->actingAs($user)->post(route('settings.phone.send'), ['phone' => '0532 123 45 67'])->assertSessionHasNoErrors();
        $this->actingAs($user)->get(route('settings.section', 'pro'))->assertSee('Doğrulama kodu');
        $this->actingAs($user)->post(route('settings.phone.verify'), ['code' => $this->lastCode()])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('905321234567', $user->phone);
        $this->assertTrue($user->hasVerifiedPhone());

        $this->actingAs($user)->post(route('settings.pro.subscribe'), ['plan' => 'monthly'])
            ->assertRedirect(route('settings.section', 'pro'));
        $this->assertSame(ProSubscription::STATUS_PENDING, $user->proSubscriptions()->sole()->status);
    }

    public function test_code_sent_for_one_user_cannot_verify_another(): void
    {
        $this->enable();
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post(route('settings.phone.send'), ['phone' => '0532 123 45 67']);
        $code = $this->lastCode();

        $this->actingAs($other)->withSession(['wa_otp.verify_phone' => '905321234567'])
            ->post(route('settings.phone.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertNull($other->fresh()->phone);
    }

    public function test_admin_settings_page_saves_without_exposing_password(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->enable();

        $this->actingAs($admin)->get('/admin/whatsapp-otp-settings')->assertOk()
            ->assertSee('WhatsApp OTP yapılandırması')->assertDontSee('gizli-sifre');

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Pages\WhatsAppOtpSettings::class)
            ->set('data.template', 'ografi_kod')
            ->set('data.from_number', '+90 850 305 98 06')
            ->set('data.password', '')
            ->call('save')
            ->assertHasNoErrors();

        $settings = WhatsAppOtpSetting::current();
        $this->assertSame('ografi_kod', $settings->template);
        $this->assertSame('908503059806', $settings->from_number);
        $this->assertSame('gizli-sifre', $settings->password, 'Boş şifre alanı kayıtlı şifreyi silmemeli.');
    }

    public function test_settings_password_is_encrypted_and_hidden(): void
    {
        $settings = $this->enable();

        $raw = \DB::table('whatsapp_otp_settings')->value('password');
        $this->assertNotSame('gizli-sifre', $raw);
        $this->assertSame('gizli-sifre', $settings->fresh()->password);
        $this->assertArrayNotHasKey('password', $settings->fresh()->toArray());
    }
}
