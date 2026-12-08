<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'cache.limiter' => 'array', 'registration.require_turnstile' => false,
            'services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);
    }

    private function data(array $extra = []): array
    {
        return array_replace(['email' => 'new@example.org',
            'password' => 'strong-password-123', 'password_confirmation' => 'strong-password-123', 'agree_rules' => '1'], $extra);
    }

    public function test_bot_and_disposable_email_do_not_create_accounts_or_send_mail(): void
    {
        Mail::shouldReceive('raw')->never();
        $this->from(route('register'))->post(route('register.store'), $this->data(['company_website' => 'bot']))->assertSessionHasErrors('email');
        $this->post(route('register.store'), $this->data(['email' => 'bot@mailinator.com']))->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_turnstile_action_is_required_and_wrong_action_is_rejected(): void
    {
        config(['registration.require_turnstile' => true, 'services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret', 'services.turnstile.hostname' => 'ografi.com']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'ografi.com'])]);
        Mail::shouldReceive('raw')->never();
        $this->from(route('register'))->post(route('register.store'), $this->data(['cf-turnstile-response' => 'token']))->assertSessionHasErrors('captcha');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_account_is_created_only_after_valid_code_and_code_cannot_be_replayed(): void
    {
        $code = '';
        Mail::shouldReceive('raw')->once()->withArgs(function ($body, $callback) use (&$code) {
            preg_match('/\b[0-9]{6}\b/', $body, $matches);
            $code = $matches[0];
            return true;
        });
        $this->post(route('register.store'), $this->data())->assertRedirect(route('register.confirm'));
        // Bekleyen kayıt oturum kimliğine bağlı (PendingRegistration); tarayıcı gibi oturum çerezini sonraki isteklere taşı.
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->from(route('register.confirm'))->post(route('register.confirm.store'), ['verification_code' => '000000'])->assertSessionHasErrors('verification_code');
        $this->post(route('register.confirm.store'), ['verification_code' => $code])->assertRedirect(route('posts.index'));
        $this->assertTrue(User::firstOrFail()->hasVerifiedEmail());
        $this->assertAuthenticated();
        $this->assertDatabaseCount('users', 1);
    }
}
