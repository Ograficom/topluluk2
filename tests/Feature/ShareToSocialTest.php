<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Services\SocialSharer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShareToSocialTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->user = User::factory()->create(['username' => 'ografi-ai']);
        config(['services.social' => [
            'users' => ['ografi-ai'],
            'facebook' => ['page_id' => '123', 'page_token' => 'sayfa'],
            'x' => ['key' => 'k', 'secret' => 's', 'token' => 't', 'token_secret' => 'ts'],
        ]]);
    }

    private function makePost(string $slug, array $values = [], ?User $user = null): Post
    {
        return Post::create($values + ['user_id' => ($user ?? $this->user)->id, 'title' => 'Yazı '.$slug, 'slug' => $slug, 'excerpt' => 'Özet',
            'body' => 'Metin', 'meta_description' => 'SEO özeti', 'is_published' => true, 'published_at' => now()->subMinutes(5)]);
    }

    public function test_new_post_is_shared_once_on_each_network(): void
    {
        $post = $this->makePost('yeni');
        $this->makePost('eski', ['published_at' => now()->subHours(5)]);
        $this->makePost('ileri', ['published_at' => now()->addHour()]);
        $this->makePost('ozel', ['audience' => 'friends']);
        $this->makePost('baskasi', [], User::factory()->create());
        Http::fake(['graph.facebook.com/*' => Http::response(['id' => '123_1']), 'api.x.com/*' => Http::response(['data' => ['id' => '9']], 201)]);

        $this->artisan('social:share')->assertSuccessful();
        $this->artisan('social:share')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/123/feed') && $request['link'] === route('posts.show', $post)
            && $request->hasHeader('Authorization', 'Bearer sayfa'));
        Http::assertSent(fn ($request) => $request->url() === 'https://api.x.com/2/tweets' && str_ends_with($request['text'], route('posts.show', $post))
            && str_contains($request->header('Authorization')[0], 'oauth_signature='));
        $this->assertSame(['sent', 'sent'], DB::table('social_shares')->pluck('status')->all());
    }

    public function test_nothing_is_sent_without_keys(): void
    {
        config(['services.social.facebook.page_token' => null, 'services.social.x.key' => null]);
        $this->makePost('yeni');
        $this->artisan('social:share')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertSame(0, DB::table('social_shares')->count());
    }

    public function test_rejected_share_is_tried_three_times(): void
    {
        config(['services.social.x.key' => null]);
        $this->makePost('yeni');
        Http::fake(['*' => Http::response(['error' => ['message' => 'Limit']], 400)]);
        foreach (range(1, 5) as $i) {
            $this->artisan('social:share');
            $this->travel(16)->minutes();
        }
        Http::assertSentCount(3);
        $this->assertSame('failed', DB::table('social_shares')->value('status'));
    }

    public function test_lost_connection_is_not_retried(): void
    {
        config(['services.social.x.key' => null]);
        $this->makePost('yeni');
        $calls = 0;
        Http::fake(function () use (&$calls) { $calls++; throw new ConnectionException('koptu'); });
        $this->artisan('social:share');
        $this->travel(16)->minutes();
        $this->artisan('social:share');
        $this->assertSame(1, $calls);
        $this->assertSame('unknown', DB::table('social_shares')->value('status'));
    }

    public function test_long_title_fits_x_limit(): void
    {
        $post = $this->makePost('uzun', ['title' => str_repeat('Çok uzun ', 27)]);
        $text = app(SocialSharer::class)->xText($post);
        $this->assertLessThanOrEqual(280, mb_strlen(str_replace(route('posts.show', $post), str_repeat('x', 23), $text)));
    }
}
