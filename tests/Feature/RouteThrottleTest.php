<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use ReflectionFunction;
use Tests\TestCase;

class RouteThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_throttled_route_has_its_own_counter(): void
    {
        $routesByCounter = [];

        foreach (Route::getRoutes() as $route) {
            if (! $this->isSiteRoute($route)) {
                continue;
            }

            foreach ($route->gatherMiddleware() as $middleware) {
                if (! is_string($middleware) || ! str_starts_with($middleware, 'throttle:')) {
                    continue;
                }

                $parameters = explode(',', substr($middleware, strlen('throttle:')));
                if (count($parameters) === 1) {
                    continue; // a named RateLimiter::for() limiter
                }

                // Without a third parameter the counter is keyed by the user (or IP) alone and shared with every other such route.
                $this->assertCount(3, $parameters, "{$route->uri()} uses {$middleware} without a counter name.");
                $routesByCounter[$parameters[2]][] = implode('|', $route->methods()).' '.$route->uri();
            }
        }

        $this->assertNotEmpty($routesByCounter);
        foreach ($routesByCounter as $counter => $routes) {
            $this->assertCount(1, $routes, "The throttle counter \"{$counter}\" is shared by: ".implode(', ', $routes));
        }
    }

    public function test_a_busy_route_does_not_use_up_the_limit_of_another(): void
    {
        $member = User::factory()->create();
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Sınırlar', 'slug' => 'sinirlar', 'is_active' => true]);
        $post = Post::create([
            'user_id' => $author->id,
            'channel_id' => $channel->id,
            'title' => 'Şikayet edilecek yazı',
            'slug' => 'sikayet-edilecek-yazi',
            'excerpt' => 'Kısa açıklama',
            'body' => 'Yazı metni',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $this->actingAs($member);
        foreach (range(1, 6) as $attempt) {
            $this->post(route('users.follow', $author))->assertRedirect();
        }

        // Reporting allows five requests in ten minutes; it must not count the follows above.
        $this->post(route('posts.report', $post), ['reason' => 'spam'])->assertRedirect();
        $this->assertDatabaseHas('post_reports', ['post_id' => $post->id, 'user_id' => $member->id]);
    }

    public function test_post_report_json_submission_returns_confirmation_and_saves_details(): void
    {
        $member = User::factory()->create();
        $author = User::factory()->create();
        $channel = Channel::create(['name' => 'Şikayetler', 'slug' => 'sikayetler', 'is_active' => true]);
        $post = Post::create([
            'user_id' => $author->id,
            'channel_id' => $channel->id,
            'title' => 'Bildirilecek yazı',
            'slug' => 'bildirilecek-yazi',
            'excerpt' => 'Açıklama',
            'body' => 'Yazı metni',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);
        \Illuminate\Support\Facades\Mail::fake();

        $url = route('posts.report', $post);
        $this->actingAs($member)->postJson($url, ['reason' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson($url, ['reason' => 'inappropriate', 'details' => 'İncelenmesi gerekiyor.'])
            ->assertCreated()->assertJsonPath('message', 'Bildirimin alındı. İnceleme için yönetime iletildi.');
        $this->assertDatabaseHas('post_reports', [
            'post_id' => $post->id,
            'user_id' => $member->id,
            'reason' => 'inappropriate',
            'details' => 'İncelenmesi gerekiyor.',
            'status' => 'pending',
        ]);
    }

    private function isSiteRoute(RoutingRoute $route): bool
    {
        $uses = $route->getAction('uses');

        if ($uses instanceof Closure) {
            return str_starts_with((string) (new ReflectionFunction($uses))->getFileName(), base_path('routes'));
        }

        return is_string($uses) && str_starts_with($uses, 'App\\');
    }
}
