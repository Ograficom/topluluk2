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

    public function test_old_design_is_the_default(): void
    {
        $this->get('/')->assertOk()->assertDontSee(self::MARKER, false);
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
        config(['redesign.preview' => false]);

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
        $assertMenu = function (bool $visible) use ($urls): void {
            foreach ($urls as $url) {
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

    public function test_emoji_reactions_are_stored_switched_and_removed(): void
    {
        [$user, , $post] = $this->content();
        $reader = User::factory()->create();
        $url = route('posts.reactions.store', ['post' => $post, 'type' => 'like']);

        $this->actingAs($reader)->postJson($url, ['emoji' => '🔥'])
            ->assertOk()
            ->assertJsonPath('emoji', '🔥')
            ->assertJsonPath('reaction', PostReaction::LIKE)
            ->assertJsonPath('likes', 1)
            ->assertJsonPath('reactions.0.emoji', '🔥');
        $this->assertDatabaseHas('post_reactions', ['post_id' => $post->id, 'user_id' => $reader->id, 'type' => 'like', 'emoji' => '🔥']);

        $this->postJson($url, ['emoji' => '👎'])
            ->assertOk()
            ->assertJsonPath('reaction', PostReaction::DISLIKE)
            ->assertJsonPath('likes', 0)
            ->assertJsonPath('dislikes', 1);

        $this->postJson($url, ['emoji' => '👎'])->assertOk()->assertJsonPath('emoji', null)->assertJsonPath('reactions', []);
        $this->assertDatabaseMissing('post_reactions', ['post_id' => $post->id, 'user_id' => $reader->id]);

        $this->postJson($url, ['emoji' => '<script>'])->assertStatus(422);
    }

    public function test_old_like_buttons_keep_working(): void
    {
        [, , $post] = $this->content();
        $reader = User::factory()->create();

        $this->actingAs($reader)->postJson(route('posts.reactions.store', ['post' => $post, 'type' => 'like']))
            ->assertOk()->assertJsonPath('reaction', 'like')->assertJsonPath('emoji', '❤️');
        $this->postJson(route('posts.reactions.store', ['post' => $post, 'type' => 'like']))
            ->assertOk()->assertJsonPath('reaction', null);
    }

    public function test_reactions_still_work_without_the_emoji_column(): void
    {
        [, , $post] = $this->content();
        $reader = User::factory()->create();
        \Illuminate\Support\Facades\Schema::table('post_reactions', fn ($table) => $table->dropColumn('emoji'));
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

        $this->actingAs($reader)->postJson($url, ['emoji' => '😂'])->assertOk()->assertJsonPath('emoji', '😂')->assertJsonPath('reactions.0.count', 1);
        $this->postJson($url, ['emoji' => '❤️'])->assertOk()->assertJsonPath('emoji', '❤️');
        $this->postJson($url, ['emoji' => '❤️'])->assertOk()->assertJsonPath('emoji', null);
        $this->postJson($url)->assertOk()->assertJsonPath('emoji', '❤️');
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
