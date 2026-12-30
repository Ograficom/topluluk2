<?php

namespace Tests\Feature;

use App\Http\Controllers\RemoteImageController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RemoteImageTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private function resolveTo(string $ip): void
    {
        $this->app->bind(RemoteImageController::class, fn () => new class($ip) extends RemoteImageController {
            public function __construct(private string $ip) {}
            protected function resolveHost(string $host): array { return [$host === 'ic.example.com' ? '10.0.0.5' : $this->ip]; }
        });
    }

    public function test_image_is_returned_for_public_link(): void
    {
        $this->resolveTo('93.184.216.34');
        Http::fake(['*' => Http::response(base64_decode(self::PNG))]);
        $this->actingAs(User::factory()->create())
            ->postJson(route('posts.remote-image'), ['url' => 'https://example.com/a.png?x=1'])
            ->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_unsafe_links_never_send_a_request(): void
    {
        $this->resolveTo('127.0.0.1');
        Http::fake();
        $user = User::factory()->create();
        foreach (['https://example.com/a.png', 'http://example.com/a.png', 'https://127.0.0.1/a.png', 'https://[::1]/a.png', 'https://example.com:8080/a.png', 'https://u:p@example.com/a.png'] as $url) {
            $this->actingAs($user)->postJson(route('posts.remote-image'), ['url' => $url])->assertUnprocessable();
        }
        Http::assertNothingSent();
    }

    public function test_redirect_to_private_network_is_rejected(): void
    {
        $this->resolveTo('93.184.216.34');
        Http::fake(['https://example.com/*' => Http::response('', 302, ['Location' => 'https://ic.example.com/x'])]);
        $this->actingAs(User::factory()->create())
            ->postJson(route('posts.remote-image'), ['url' => 'https://example.com/a.png'])->assertUnprocessable();
        Http::assertSentCount(1);
    }

    public function test_non_image_and_guest_are_rejected(): void
    {
        $this->postJson(route('posts.remote-image'), ['url' => 'https://example.com/a'])->assertUnauthorized();
        $this->resolveTo('93.184.216.34');
        Http::fake(['*' => Http::response('<html></html>')]);
        $this->actingAs(User::factory()->create())
            ->postJson(route('posts.remote-image'), ['url' => 'https://example.com/a'])->assertUnprocessable();
    }
}
