<?php

namespace Tests\Feature;

use App\Services\ContactSpamProtection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContactSpamProtectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'cache.limiter' => 'array',
            'services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);
        Cache::flush();
    }

    private function request(array $input = []): Request
    {
        return Request::create('/contacts', 'POST', $input, [], [], ['REMOTE_ADDR' => '192.0.2.25']);
    }

    public function test_guest_cannot_use_ografi_email_addresses(): void
    {
        foreach (['info@ografi.com', 'Support@OGRAFI.COM', 'admin@mail.ografi.com'] as $email) {
            try {
                app(ContactSpamProtection::class)->validateSubmission(
                    $this->request(), ['email' => $email, 'message' => 'Test message']
                );
                $this->fail('Internal sender should have been rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('email', $exception->errors());
            }
        }
    }

    public function test_authenticated_internal_sender_is_rejected(): void
    {
        $request = $this->request();
        $user = new \App\Models\User();
        $user->email = 'support@ografi.com';
        $request->setUserResolver(fn () => $user);

        try {
            app(ContactSpamProtection::class)->validateSubmission(
                $request, ['email' => 'external@example.org', 'message' => 'Test message']
            );
            $this->fail('Internal sender should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('contact_security', $exception->errors());
        }
    }

    public function test_external_domain_with_similar_name_is_allowed(): void
    {
        app(ContactSpamProtection::class)->validateSubmission(
            $this->request(), ['email' => 'test@notografi.com', 'message' => 'External sender']
        );
        $this->assertTrue(true);
    }

    public function test_honeypot_rejects_bot(): void
    {
        $this->expectException(ValidationException::class);
        app(ContactSpamProtection::class)->validateSubmission(
            $this->request(['company_website' => 'example.org']),
            ['email' => 'test@example.org', 'message' => 'Merhaba']
        );
    }

    public function test_duplicate_is_rejected_across_senders(): void
    {
        $service = app(ContactSpamProtection::class);
        $service->validateSubmission($this->request(), ['email' => 'a@example.org', 'message' => 'Merhaba destek']);
        $this->expectException(ValidationException::class);
        $service->validateSubmission($this->request(), ['email' => 'b@example.org', 'message' => ' MERHABA  DESTEK ']);
    }

    public function test_link_heavy_messages_are_quarantined(): void
    {
        $service = app(ContactSpamProtection::class);
        $this->assertFalse($service->isSuspicious(['subject' => 'Hata', 'message' => 'https://ografi.com']));
        $this->assertTrue($service->isSuspicious(['subject' => 'Reklam', 'message' => 'https://a.example https://b.example https://c.example https://d.example']));
    }

    public function test_turnstile_checks_action_and_hostname(): void
    {
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret', 'services.turnstile.hostname' => 'ografi.com']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'ografi.com'])]);
        app(ContactSpamProtection::class)->verifyTurnstile($this->request(['cf-turnstile-response' => 'token']));
        Http::assertSentCount(1);
    }

    public function test_turnstile_rejects_wrong_hostname(): void
    {
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret', 'services.turnstile.hostname' => 'ografi.com']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'other.example'])]);
        $this->expectException(ValidationException::class);
        app(ContactSpamProtection::class)->verifyTurnstile($this->request(['cf-turnstile-response' => 'token']));
    }

    public function test_turnstile_rejects_missing_token(): void
    {
        config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
        $this->expectException(ValidationException::class);
        app(ContactSpamProtection::class)->verifyTurnstile($this->request());
    }

    public function test_fourth_message_from_same_ip_is_rejected(): void
    {
        $service = app(ContactSpamProtection::class);
        for ($i = 0; $i < 3; $i++) {
            $service->validateSubmission($this->request(), ['email' => "user{$i}@example.org", 'message' => "Message {$i}"]);
        }
        $this->expectException(ValidationException::class);
        $service->validateSubmission($this->request(), ['email' => 'other@example.org', 'message' => 'Fourth message']);
    }
}
