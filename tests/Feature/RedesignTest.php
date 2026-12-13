<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Yeni tasarım (config/redesign.php): açma, kapama, önizleme ve emoji tepkileri.
 */
class RedesignTest extends TestCase
{
    use RefreshDatabase;

    private const MARKER = 'data-tasarim="yeni"';

    public function test_new_design_is_the_default(): void
    {
        // 4 Aralık 2026'dan beri (a27fbb52) yeni tasarım varsayılan; OGRAFI_REDESIGN=false eskisine döndürür.
        $this->get('/')->assertOk()->assertSee(self::MARKER, false);

        config(['redesign.enabled' => false]);
        $this->get('/')->assertOk()->assertDontSee(self::MARKER, false);
    }

    public function test_home_seo_title_does_not_repeat_brand_in_either_layout(): void
    {
        foreach ([true, false] as $enabled) {
            config(['redesign.enabled' => $enabled, 'redesign.preview' => false]);
            $html = $this->get('/')->assertOk()->getContent();
            $dom = new \DOMDocument();
            $this->assertTrue(@$dom->loadHTML($html));
            $xpath = new \DOMXPath($dom);
            $title = $xpath->evaluate('string(//title)');
            $brand = $xpath->evaluate('string(//meta[@property="og:site_name"]/@content)');
            $this->assertNotSame('', $brand);
            $this->assertSame(1, substr_count(mb_strtolower($title), mb_strtolower($brand)));
            $this->assertSame($title, $xpath->evaluate('string(//meta[@property="og:title"]/@content)'));
            $this->assertSame($title, $xpath->evaluate('string(//meta[@name="twitter:title"]/@content)'));
        }
    }

    public function test_preview_link_switches_one_browser_and_remembers_it(): void
    {
        $this->get('/?tasarim=yeni')
            ->assertOk()
            ->assertSee(self::MARKER, false)
            ->assertCookie('ografi_tasarim', 'yeni', false);

        $this->withUnencryptedCookie('ografi_tasarim', 'yeni')->get('/')->assertSee(self::MARKER, false);

        $this->get('/?tasarim=eski')
            ->assertOk()
            ->assertDontSee(self::MARKER, false)
            ->assertCookie('ografi_tasarim', 'eski', false);
    }

    public function test_preview_can_be_turned_off(): void
    {
        config(['redesign.enabled' => false, 'redesign.preview' => false]);

        $this->get('/?tasarim=yeni')->assertOk()->assertDontSee(self::MARKER, false)->assertCookieMissing('ografi_tasarim');
    }

    public function test_enabled_design_renders_the_main_pages(): void
    {
        config(['redesign.enabled' => true]);
        [$user, $channel, $post] = $this->content();

        $this->get('/')->assertOk()->assertSee(self::MARKER, false)->assertSee($post->title);
        $this->get('/?sort=popular&period=week')->assertOk()->assertSee(self::MARKER, false);
        $this->get('/?q=Karadeniz')->assertOk()->assertSee($post->title);
        $this->get(route('posts.show', $post))->assertOk()->assertSee($post->title)->assertSee('Yorumlar')->assertSee('İlk yorum');
        $this->get(route('channels.index'))->assertOk()->assertSee(self::MARKER, false);
        $this->get(route('channels.show', $channel))->assertOk()->assertSee($channel->name);
        $this->get(route('profiles.show', $user->username))->assertOk()->assertSee($user->displayName());
        // tags.index: CommunityController::tags uses HAVING without GROUP BY, which MySQL allows and SQLite (tests) does not.
        $this->get(route('members.index'))->assertOk();
        $this->get(route('login'))->assertOk()->assertSee(self::MARKER, false);
        $this->get('/bu-sayfa-yok-'.uniqid())->assertNotFound();

        $this->actingAs($user);
        $this->get('/')->assertOk()->assertSee('notificationMenuButton', false)->assertSee('Çıkış yap');
        $this->get(route('notifications.index'))->assertOk();
        $this->get(route('favorites.index'))->assertOk();
        $this->get(route('settings.edit'))->assertOk();
        $this->get(route('messenger.index'))->assertOk();
        $this->get(route('posts.create'))->assertOk();
        $this->getJson(route('notifications.feed'))->assertOk();
    }

    public function test_not_found_uses_the_normal_three_column_layout(): void
    {
        config(['redesign.enabled' => true]);
        [$user, $channel, $post] = $this->content();

        foreach (['/bu-sayfa-yok-404', '/posts/bu-yazi-yok-404'] as $url) {
            $this->get($url)->assertNotFound()
                ->assertSee(self::MARKER, false)
                ->assertSee('id="icerik"', false)
                ->assertSee('class="kart bos"', false)
                ->assertSee('id="ografi-404-skeleton-styles"', false)
                ->assertSee('data-404-skeleton', false)
                ->assertSee('ografi-404-shimmer', false)
                ->assertSee('prefers-reduced-motion: reduce', false)
                ->assertSee('>404</h1>', false)
                ->assertSee('assets/redesign/empty-404.svg', false)
                ->assertSee('Aradığın sayfa bulunamadı.')
                ->assertSee('Ana sayfaya dön')
                ->assertSee('content="noindex,follow"', false)
                ->assertSee($channel->name)
                ->assertDontSee('Aradığın sayfa burada değil.');
        }

        $this->get('/')->assertOk()->assertDontSee('id="ografi-404-skeleton-styles"', false);

        $this->actingAs($user)->get('/bu-sayfa-yok-404')->assertNotFound()
            ->assertSee('data-authenticated="true"', false)
            ->assertSee('Abonelikler')
            ->assertSee('>404</h1>', false);

        config(['redesign.enabled' => false]);
        $this->get('/bu-sayfa-yok-404')->assertNotFound()
            ->assertDontSee(self::MARKER, false)
            ->assertSee('>404</h1>', false);
    }

    public function test_contacts_skeleton_is_scoped_to_the_existing_form(): void
    {
        config(['redesign.enabled' => true, 'services.turnstile.site_key' => null]);
        [$user] = $this->content();

        $assertForm = function ($response): void {
            $response->assertOk()
                ->assertSee('id="ografi-contacts-skeleton-styles"', false)
                ->assertSee('data-contacts-skeleton action=', false)
                ->assertSee('ografi-contacts-shimmer', false)
                ->assertSee('prefers-reduced-motion: reduce', false)
                ->assertSee('id="contact-sub"', false)
                ->assertSee('id="contact-recipient"', false)
                ->assertSee('id="contact-message"', false)
                ->assertSee('id="contact-attachments"', false)
                ->assertSee('id="contact-submit"', false);
            $this->assertSame(1, substr_count($response->getContent(), 'id="contact-form"'));
        };

        $assertForm($this->get(route('contacts'))->assertSee('id="contact-email"', false));
        $assertForm($this->actingAs($user)->get(route('contacts'))->assertSee('Hesabın'));
        $this->get('/')->assertOk()->assertDontSee('id="ografi-contacts-skeleton-styles"', false);
    }

    public function test_home_skeleton_polish_is_scoped_to_the_feed(): void
    {
        config(['redesign.enabled' => true]);
        [$author, $channel, $post] = $this->content();

        foreach (['/', '/?sort=popular'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('id="r6-home-skeleton"', false)
                ->assertSee('r6-skeleton-shimmer', false)
                ->assertSee($post->title)
                ->assertSee('data-post-id="'.$post->id.'"', false);
        }

        foreach (['/?q=Karadeniz', route('posts.show', $post), route('channels.show', $channel)] as $url) {
            $this->get($url)->assertOk()->assertDontSee('id="r6-home-skeleton"', false);
        }

        $this->actingAs($author)->get('/')->assertOk()
            ->assertSee('id="r6-home-skeleton"', false)
            ->assertSee($post->title);
    }

    public function test_post_menu_follows_subscription_state_for_readers(): void
    {
        config(['redesign.enabled' => true]);
        [$author, , $post] = $this->content();
        $reader = User::factory()->create();
        $urls = ['/', route('posts.show', $post)];
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-member-post-menu="true"', false);
        }

        $this->actingAs($reader);
        // Yazı sayfasında menüde "Çevrimdışı kaydet" de olduğundan menü her okura görünür (abonelikten bağımsız).
        $showHtml = $this->get(route('posts.show', $post))->assertOk()->getContent();
        $this->assertStringContainsString('data-r6-cevrimdisi=', $showHtml);
        $this->assertDoesNotMatchRegularExpression('/data-member-post-menu="true"[^>]*\\shidden/', $showHtml);
        $assertMenu = function (bool $visible): void {
            foreach (['/'] as $url) {
                $response = $this->get($url)->assertOk();
                $this->assertMatchesRegularExpression('/data-member-post-menu="true"\\s+data-follow-only/', $response->getContent());
                $hidden = preg_match('/data-member-post-menu="true"\\s+data-follow-only\\s+hidden/', $response->getContent()) === 1;
                $this->assertSame(! $visible, $hidden);
            }
        };
        $assertMenu(false);
        $this->postJson(route('users.follow', $author))->assertOk()->assertJsonPath('following', true);
        $assertMenu(true);
        $this->postJson(route('users.follow', $author))->assertOk()->assertJsonPath('following', false);
        $assertMenu(false);

        // Owners must retain edit, pin and delete access on their own posts.
        $this->actingAs($author);
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('data-member-post-menu="true"', false)
                ->assertDontSee('data-follow-only', false);
        }
    }

    /** 4 Aralık 2026'dan beri tepkiler katalogdaki kalıcı kimlikleriyle (r:12 gibi) saklanır ve döner (CustomReactions). */
    private function reactionToken(string $emoji): string
    {
        $token = \App\Support\CustomReactions::tokenFor($emoji);
        $this->assertStringStartsWith('r:', $token, "{$emoji} tepki kataloğunda yok.");

        return $token;
    }

    public function test_emoji_reactions_are_stored_switched_and_removed(): void
    {
        [$user, , $post] = $this->content();
        $reader = User::factory()->create();
        $url = route('posts.reactions.store', ['post' => $post, 'type' => 'like']);
        $fire = $this->reactionToken('🔥');

        $this->actingAs($reader)->postJson($url, ['emoji' => '🔥'])
            ->assertOk()
            ->assertJsonPath('emoji', $fire)
            ->assertJsonPath('reaction', PostReaction::LIKE)
            ->assertJsonPath('likes', 1)
            ->assertJsonPath('reactions.0.emoji', $fire);
        $this->assertDatabaseHas('post_reactions', ['post_id' => $post->id, 'user_id' => $reader->id, 'type' => 'like', 'emoji' => $fire]);
        // Seçici kimlikle de gönderebilir.
        $this->postJson($url, ['emoji' => $fire])->assertOk()->assertJsonPath('emoji', null);
        $this->postJson($url, ['emoji' => '🔥'])->assertOk()->assertJsonPath('emoji', $fire);

        $this->postJson($url, ['emoji' => '👎'])
            ->assertOk()
            ->assertJsonPath('reaction', PostReaction::DISLIKE)
            ->assertJsonPath('likes', 0)
            ->assertJsonPath('dislikes', 1);

        $this->postJson($url, ['emoji' => '👎'])->assertOk()->assertJsonPath('emoji', null)->assertJsonPath('reactions', []);
        $this->assertDatabaseMissing('post_reactions', ['post_id' => $post->id, 'user_id' => $reader->id]);

        // Katalogda olmayan tepki kabul edilmez (PostInteractionController: izin yok, 403).
        $this->postJson($url, ['emoji' => '<script>'])->assertForbidden();
        $this->assertDatabaseMissing('post_reactions', ['post_id' => $post->id, 'user_id' => $reader->id]);
    }

    public function test_old_like_buttons_keep_working(): void
    {
        [, , $post] = $this->content();
        $reader = User::factory()->create();

        $this->actingAs($reader)->postJson(route('posts.reactions.store', ['post' => $post, 'type' => 'like']))
            ->assertOk()->assertJsonPath('reaction', 'like')->assertJsonPath('emoji', $this->reactionToken('❤️'));
        $this->postJson(route('posts.reactions.store', ['post' => $post, 'type' => 'like']))
            ->assertOk()->assertJsonPath('reaction', null);
    }

    public function test_reactions_still_work_without_the_emoji_column(): void
    {
        [, , $post] = $this->content();
        $reader = User::factory()->create();
        // Göçlerden önceki hâl (kod sunucuya göçlerden birkaç saniye önce gelir): emoji sütunu ve tepki kataloğu yok.
        \Illuminate\Support\Facades\Schema::table('post_reactions', fn ($table) => $table->dropColumn('emoji'));
        \Illuminate\Support\Facades\DB::table('custom_reactions')->delete();
        \Illuminate\Support\Facades\DB::table('reaction_picker_settings')->delete();
        $cache = new \ReflectionProperty(\App\Support\Reactions::class, 'emojiColumns');
        $cache->setValue(null, []);

        try {
            $this->actingAs($reader)->postJson(route('posts.reactions.store', ['post' => $post, 'type' => 'like']), ['emoji' => '🔥'])
                ->assertOk()->assertJsonPath('reaction', 'like')->assertJsonPath('emoji', '❤️')->assertJsonPath('likes', 1);
            $this->get('/?tasarim=yeni')->assertOk()->assertSee($post->title);
        } finally {
            $cache->setValue(null, []);
        }
    }

    public function test_comment_emoji_reactions(): void
    {
        [, , $post, $comment] = $this->content();
        $reader = User::factory()->create();
        $url = route('posts.comments.reactions.like', ['post' => $post, 'comment' => $comment]);

        $laugh = $this->reactionToken('😂');
        $heart = $this->reactionToken('❤️');

        $this->actingAs($reader)->postJson($url, ['emoji' => '😂'])->assertOk()->assertJsonPath('emoji', $laugh)->assertJsonPath('reactions.0.count', 1);
        $this->postJson($url, ['emoji' => '❤️'])->assertOk()->assertJsonPath('emoji', $heart);
        $this->postJson($url, ['emoji' => '❤️'])->assertOk()->assertJsonPath('emoji', null);
        $this->postJson($url)->assertOk()->assertJsonPath('emoji', $heart);
    }

    public function test_channel_subscription_answers_json(): void
    {
        [, $channel] = $this->content();
        $reader = User::factory()->create();

        $this->actingAs($reader)->postJson(route('channels.subscribe', $channel))->assertOk()->assertJsonPath('subscribed', true);
        $this->postJson(route('channels.subscribe', $channel))->assertOk()->assertJsonPath('subscribed', false);
    }

    /** @return array{0: User, 1: Channel, 2: Post, 3: Comment} */
    private function content(): array
    {
        $user = User::factory()->create(['name' => 'Ografi Yazar', 'username' => 'ografi-yazar']);
        $channel = Channel::create(['name' => 'Yerel Haber', 'slug' => 'yerel-haber', 'is_active' => true]);
        $post = Post::create([
            'user_id' => $user->id,
            'channel_id' => $channel->id,
            'title' => 'DOSYA HABER: Karadeniz’i Tehdit Eden Riskler',
            'slug' => 'dosya-haber-karadeniz',
            'excerpt' => 'İklim değişikliği, kirlilik ve aşırı avlanma Karadeniz ekosistemini tehdit ediyor.',
            'body' => json_encode(['blocks' => [
                ['type' => 'header', 'data' => ['text' => 'Riskler', 'level' => 2]],
                ['type' => 'paragraph', 'data' => ['text' => 'Karadeniz’de <b>aşırı avlanma</b> sürüyor.']],
                ['type' => 'list', 'data' => ['style' => 'unordered', 'items' => ['Kirlilik', 'İklim']]],
            ]]),
            'tags' => ['haber', 'çevre'],
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);
        $comment = Comment::create(['post_id' => $post->id, 'user_id' => $user->id, 'body' => 'İlk yorum']);

        return [$user, $channel, $post, $comment];
    }
}
