<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Comment;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\AdContentSafety;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdContentSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_safe_feed_renders_google_code_but_restricted_pages_do_not(): void
    {
        $owner = User::factory()->create();
        $post = Post::create([
            'user_id' => $owner->id,
            'title' => 'Güvenli örnek yazı',
            'slug' => 'guvenli-ornek-yazi',
            'excerpt' => 'Örnek açıklama',
            'body' => 'Normal yazı içeriği.',
            'audience' => 'public',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        Advertisement::create([
            'user_id' => $owner->id,
            'advertiser_company_name' => 'Örnek şirket',
            'title' => 'Örnek reklam',
            'description' => 'Örnek kampanya',
            'target_url' => 'https://example.com',
            'status' => 'approved',
            'billing_type' => 'free',
            'payment_status' => 'pending',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'show_in_feed' => true,
            'show_in_sidebar_widget' => true,
            'show_above_header' => true,
            'html_code' => '<script src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js"></script><ins class="adsbygoogle" data-ad-client="ca-pub-2757890964104827" data-ad-slot="1234567890"></ins>',
        ]);

        $script = 'pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=';
        $slot = '<ins class="adsbygoogle"';

        config(['redesign.enabled' => true]);
        $this->get('/')->assertOk()->assertDontSee($script, false)
            ->assertSee('id="r6HeaderAd"', false)
            ->assertSee('class="kutu reklam sidebar-ad-widget"', false)
            ->assertSee('aria-label="Reklam alanı"', false)
            ->assertSee('id="feed-ad-', false)
            ->assertSee('data-recommendations-menu', false);
        config(['advertising.google_cmp_configured' => true]);
        $this->get('/')->assertOk()->assertDontSee($script, false);
        $this->withUnencryptedCookie('ografi_cookie_consent', json_encode([
            'version' => 2, 'categories' => ['marketing' => true], 'updatedAt' => now()->toIso8601String(),
        ]));

        // A missing CMP must not globally suppress consented non-personalized placements.
        config(['advertising.google_cmp_configured' => false]);
        $this->get('/')->assertOk()->assertSee($script, false)->assertSee('requestNonPersonalizedAds = 1', false);

        foreach ([false, true] as $redesign) {
            config(['redesign.enabled' => $redesign]);
            $post->update(['is_adult' => false, 'ads_blocked' => false]);
            $this->get('/')->assertOk()->assertSee($script, false)->assertSee($slot, false);
            $this->get(route('posts.show', $post))->assertOk()->assertSee($script, false);

            $post->update(['ads_blocked' => true]);
            $this->get('/')->assertOk()->assertSee($post->title)->assertDontSee($script, false)->assertDontSee($slot, false);
            $this->get(route('posts.show', $post))->assertOk()->assertDontSee($script, false)->assertDontSee($slot, false);

            $post->update(['ads_blocked' => false, 'is_adult' => true]);
            $this->get('/')->assertOk()->assertDontSee($script, false)->assertDontSee($slot, false);
            $this->get(route('posts.show', $post))->assertOk()->assertDontSee($script, false);
        }

        $post->update(['is_adult' => false]);
        $settings = SiteSetting::query()->firstOrCreate(['id' => 1], ['brand_name' => 'OgraFi']);
        $this->assertNotNull($settings);
        $settings->forceFill(['comment_spam_words' => ['yasakörnek']])->save();
        $comment = Comment::create([
            'user_id' => $owner->id,
            'post_id' => $post->id,
            'body' => 'yasakörnek',
            'is_spam' => false,
        ]);
        $this->get(route('posts.show', $post))->assertOk()->assertDontSee($script, false)->assertDontSee($slot, false);
        $comment->delete();
        $this->get('/')->assertOk()->assertSee($script, false);
        $this->get('/?q=örnek')->assertOk()->assertDontSee($script, false);
        $this->withUnencryptedCookie('ografi_cookie_consent', json_encode([
            'version' => 2, 'categories' => ['marketing' => false], 'updatedAt' => now()->toIso8601String(),
        ]))->get('/')->assertOk()->assertDontSee($script, false);
        $this->withUnencryptedCookie('ografi_cookie_consent', json_encode([
            'version' => 2, 'categories' => ['marketing' => true], 'updatedAt' => now()->subDays(181)->toIso8601String(),
        ]))->get('/')->assertOk()->assertDontSee($script, false);
    }

    public function test_redesign_only_checks_the_two_comments_that_the_sidebar_renders(): void
    {
        $owner = User::factory()->create();
        $post = Post::create([
            'user_id' => $owner->id, 'title' => 'Normal yazı', 'slug' => 'sidebar-safety-test',
            'excerpt' => 'Özet', 'body' => 'Normal içerik', 'audience' => 'public',
            'is_published' => true, 'is_spam' => false, 'is_adult' => false, 'published_at' => now()->subHour(),
        ]);
        foreach ([true, false, false] as $index => $spam) {
            $comment = Comment::create(['user_id' => $owner->id, 'post_id' => $post->id, 'body' => 'Yorum', 'is_spam' => $spam]);
            $comment->forceFill(['created_at' => now()->subMinutes(3 - $index)])->saveQuietly();
        }
        request()->setRouteResolver(fn () => (new \Illuminate\Routing\Route('GET', '/', fn () => null))->name('posts.index'));
        \Illuminate\Support\Facades\View::share('redesign', false);
        AdContentSafety::prepare([$post]);
        $this->assertSame('restricted_comment', AdContentSafety::decision());

        \Illuminate\Support\Facades\View::share('redesign', true);
        AdContentSafety::prepare([$post]);
        $this->assertSame('eligible', AdContentSafety::decision());
    }

    public function test_word_matches_and_adult_flags_are_independent_of_spam_flag(): void
    {
        $post = new Post([
            'title' => 'Normal başlık',
            'body' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Yasakörnek']]]]),
            'audience' => 'public',
            'is_published' => true,
            'is_spam' => false,
        ]);
        $this->assertTrue(AdContentSafety::postBlocked($post, ['yasakörnek'], []));
        $this->assertFalse(AdContentSafety::postBlocked($post, ['farklı'], []));
        $post->is_adult = true;
        $this->assertTrue(AdContentSafety::postBlocked($post, [], []));
    }
}
