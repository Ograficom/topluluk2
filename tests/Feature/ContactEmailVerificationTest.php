<?php

namespace Tests\Feature;

use App\Services\ContactEmailVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContactEmailVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cache.default' => 'array',
            'cache.limiter' => 'array',
            'session.driver' => 'array',
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
            'services.contact_spam.blocked_ips' => '',
            'services.contact_spam.blocked_emails' => '',
        ]);
        Cache::flush();
    }

    private function contactRequest(): Request
    {
        $request = Request::create('/contacts/code', 'POST', [], [], [], ['REMOTE_ADDR' => '192.0.2.42']);
        $session = app('session')->driver();
        $session->start();
        $request->setLaravelSession($session);
        return $request;
    }

    private function sendCode(Request $request, string $email): string
    {
        $code = '';
        Mail::shouldReceive('raw')->once()->withArgs(function ($body, $callback) use (&$code) {
            preg_match('/\b[0-9]{6}\b/', $body, $matches);
            $code = $matches[0] ?? '';
            return $code !== '';
        });
        app(ContactEmailVerification::class)->send($request, ['email' => $email]);
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
        return $code;
    }

    public function test_code_is_required_and_single_use(): void
    {
        $request = $this->contactRequest();
        $email = 'visitor@example.org';
        $code = $this->sendCode($request, $email);
        $verification = app(ContactEmailVerification::class);
        $called = false;
        try {
            $verification->consume($request, ['email' => $email], fn () => null);
            $this->fail('Unverified challenge was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('verification_code', $exception->errors());
        }
        $verification->verify($request, ['email' => $email, 'verification_code' => $code]);
        $this->assertTrue($verification->isVerified($request, $email));
        $this->assertFalse($verification->hasPendingCode($request, $email));
        $verification->consume($request, ['email' => $email, 'verification_code' => $code], function () use (&$called) {
            $called = true;
        });
        $this->assertTrue($called);
        $this->expectException(ValidationException::class);
        $verification->consume($request, ['email' => $email, 'verification_code' => $code], fn () => null);
    }

    public function test_code_cannot_be_used_for_a_different_address(): void
    {
        $request = $this->contactRequest();
        $code = $this->sendCode($request, 'visitor@example.org');
        $this->expectException(ValidationException::class);
        app(ContactEmailVerification::class)->verify($request, ['email' => 'different@example.org', 'verification_code' => $code]);
    }

    public function test_own_domain_is_blocked_before_email_is_sent(): void
    {
        Mail::shouldReceive('raw')->never();
        $this->expectException(ValidationException::class);
        app(ContactEmailVerification::class)->send($this->contactRequest(), ['email' => 'fake@ografi.com']);
    }

    public function test_five_wrong_codes_invalidate_the_challenge(): void
    {
        $request = $this->contactRequest();
        $email = 'visitor@example.org';
        $code = $this->sendCode($request, $email);
        $wrong = $code === '123456' ? '654321' : '123456';
        $verification = app(ContactEmailVerification::class);
        for ($i = 0; $i < 5; $i++) {
            try {
                $verification->verify($request, ['email' => $email, 'verification_code' => $wrong]);
                $this->fail('Wrong code was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('verification_code', $exception->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $verification->verify($request, ['email' => $email, 'verification_code' => $code]);
    }

    public function test_verified_account_can_submit_without_a_second_email_code(): void
    {
        $request = $this->contactRequest();
        $user = new \App\Models\User;
        $user->email = 'visitor@example.org';
        $user->email_verified_at = now();
        $request->setUserResolver(fn () => $user);
        $service = app(ContactEmailVerification::class);
        $this->assertFalse($service->requiresCode($request));
        $called = false;
        $service->consume($request, [], function () use (&$called) { $called = true; });
        $this->assertTrue($called);
        $user->email_verified_at = null;
        $this->assertTrue($service->requiresCode($request));
        $this->expectException(ValidationException::class);
        $service->consume($request, [], fn () => null);
    }

    public function test_verified_account_still_cannot_use_blocked_sender(): void
    {
        $request = $this->contactRequest();
        $user = new \App\Models\User;
        $user->email = 'support@ografi.com';
        $user->email_verified_at = now();
        $request->setUserResolver(fn () => $user);
        $this->expectException(ValidationException::class);
        app(ContactEmailVerification::class)->consume($request, [], fn () => null);
    }
}
