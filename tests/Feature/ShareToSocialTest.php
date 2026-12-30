<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\SocialToken;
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
            'x' => ['client_id' => 'cid', 'client_secret' => 'gizli'],
        ]]);
        SocialToken::create(['network' => 'x', 'access_token' => 'x-eski', 'refresh_token' => 'x-yenile', 'expires_at' => now()->addHours(2)]);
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
        Http::fake(['graph.facebook.com/*/feed' => Http::response(['id' => '123_1']), 'graph.facebook.com/*' => Http::response(['name' => 'Ografi', 'access_token' => 'sayfa-anahtari']), 'api.x.com/*' => Http::response(['data' => ['id' => '9']], 201)]);

        $this->artisan('social:share')->assertSuccessful();
        $this->artisan('social:share')->assertSuccessful();

        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/123/feed') && $request['link'] === route('posts.show', $post)
            && $request->hasHeader('Authorization', 'Bearer sayfa-anahtari'));
        Http::assertSent(fn ($request) => $request->url() === 'https://api.x.com/2/tweets' && str_ends_with($request['text'], route('posts.show', $post))
            && $request->hasHeader('Authorization', 'Bearer x-eski'));
        $this->assertSame(['sent', 'sent'], DB::table('social_shares')->pluck('status')->all());
    }

    public function test_nothing_is_sent_without_keys(): void
    {
        config(['services.social.facebook.page_token' => null, 'services.social.x.client_id' => null]);
        $this->makePost('yeni');
        $this->artisan('social:share')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertSame(0, DB::table('social_shares')->count());
    }

    public function test_rejected_share_is_tried_three_times(): void
    {
        config(['services.social.x.client_id' => null]);
        $this->makePost('yeni');
        Http::fake(['*/feed' => Http::response(['error' => ['message' => 'Limit']], 400), '*' => Http::response(['name' => 'Ografi', 'access_token' => 'sayfa-anahtari'])]);
        foreach (range(1, 5) as $i) {
            $this->artisan('social:share');
            $this->travel(16)->minutes();
        }
        $this->assertCount(3, Http::recorded(fn ($request) => str_ends_with($request->url(), '/feed')));
        $this->assertSame('failed', DB::table('social_shares')->value('status'));
    }

    public function test_lost_connection_is_not_retried(): void
    {
        config(['services.social.x.client_id' => null]);
        $this->makePost('yeni');
        $calls = 0;
        Http::fake(function ($request) use (&$calls) { if (! str_ends_with($request->url(), '/feed')) return Http::response(['access_token' => 'sayfa-anahtari']); $calls++; throw new ConnectionException('koptu'); });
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

    public function test_x_token_is_refreshed_once_and_saved_encrypted(): void
    {
        config(['services.social.facebook.page_token' => null]);
        SocialToken::query()->first()->update(['expires_at' => now()->subMinute()]);
        $this->makePost('yeni');
        Http::fake(['*/oauth2/token' => Http::response(['access_token' => 'x-yeni', 'refresh_token' => 'x-yenile-2', 'expires_in' => 7200]),
            '*/2/tweets' => Http::response(['data' => ['id' => '9']], 201)]);
        $this->artisan('social:share')->assertSuccessful();
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/2/tweets') && $request->hasHeader('Authorization', 'Bearer x-yeni'));
        $this->assertSame('x-yenile-2', SocialToken::query()->first()->refresh_token);
        $this->assertStringNotContainsString('x-yenile-2', DB::table('social_tokens')->value('refresh_token'));
    }

    public function test_x_account_connects_only_from_a_server_started_request(): void
    {
        SocialToken::query()->delete();
        Http::fake(['*/oauth2/token' => Http::response(['access_token' => 'a', 'refresh_token' => 'r', 'expires_in' => 7200])]);
        $this->get('/auth/x-paylasim/donus?state=uydurma&code=1')->assertNotFound();

        $this->artisan('social:connect-x')->assertSuccessful();
        parse_str((string) parse_url(app(\App\Services\XAccount::class)->authorizeUrl(), PHP_URL_QUERY), $query);
        $verifier = SocialToken::query()->first()->verifier;
        $this->get('/auth/x-paylasim/donus?code=kod&state='.$query['state'])->assertOk()->assertSee('X hesabı bağlandı');
        Http::assertSent(fn ($request) => $request['code_verifier'] === $verifier && $request['redirect_uri'] === $query['redirect_uri']
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('cid:gizli'))
            && $query['code_challenge'] === rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='));
        $this->assertSame('r', SocialToken::query()->first()->refresh_token);
        $this->get('/auth/x-paylasim/donus?code=kod&state='.$query['state'])->assertNotFound();
    }

    public function test_backlog_shares_old_posts_once_and_retries_failed_ones(): void
    {
        \Illuminate\Support\Sleep::fake();
        $old = $this->makePost('eski', ['published_at' => now()->subDays(3)]);
        $this->makePost('yeni');
        $this->makePost('ileri', ['published_at' => now()->addHour()]);
        DB::table('social_shares')->insert(['post_id' => $old->id, 'network' => 'x', 'status' => 'failed', 'attempts' => 3, 'created_at' => now(), 'updated_at' => now()]);
        Http::fake(['graph.facebook.com/*/feed' => Http::response(['id' => '1']), 'graph.facebook.com/*' => Http::response(['access_token' => 'sayfa-anahtari']),
            'api.x.com/*' => Http::response(['data' => ['id' => '9']], 201)]);
        $this->artisan('social:share', ['--backlog' => true])->assertSuccessful();
        $this->artisan('social:share', ['--backlog' => true])->assertSuccessful();
        $this->assertCount(2, Http::recorded(fn ($request) => str_ends_with($request->url(), '/feed')));
        $this->assertCount(2, Http::recorded(fn ($request) => str_ends_with($request->url(), '/2/tweets')));
        $this->assertSame(4, DB::table('social_shares')->where('status', 'sent')->count());
    }

    public function test_backlog_stops_a_network_that_rejects(): void
    {
        \Illuminate\Support\Sleep::fake();
        config(['services.social.facebook.page_token' => null]);
        $this->makePost('bir');
        $this->makePost('iki');
        Http::fake(['*' => Http::response(['title' => 'CreditsDepleted'], 402)]);
        $this->artisan('social:share', ['--backlog' => true])->expectsOutputToContain('CreditsDepleted');
        Http::assertSentCount(1);
    }
}
