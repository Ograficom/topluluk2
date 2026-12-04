<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 18+ yazılar akışta kalır (Enes'in isteği: "+18 etiketi atınca hiç görünmüyor"): görseli ve videosu 18+ içeriği
 * açmamış okura bulanık kapakla gösterilir, devamı kartın içinde açılmaz; yazının sayfası eskisi gibi kapalı.
 */
class AdultContentFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['redesign.enabled' => true]);
    }

    public function test_feeds_show_adult_posts_behind_the_blurred_cover(): void
    {
        [$channel, $adult, $plain] = $this->content();

        foreach ([route('posts.index'), route('channels.show', $channel), route('profiles.show', 'gece-yazari'), route('posts.latest')] as $url) {
            $html = $this->get($url)->assertOk()->assertSee('Gece yarısı yazısı')->assertSee('Sade yazı')->getContent();
            $this->assertStringContainsString('data-censored="post-'.$adult->id.'-images"', $html, $url);
            $this->assertStringNotContainsString('data-censored="post-'.$plain->id.'-images"', $html, $url);
        }

        $html = $this->get(route('posts.index'))->getContent();
        // Kapağın altındaki bağlantı klavyeyle açılmaz; devamı yazının sayfasına gider, kartın içine yüklenmez.
        $this->assertMatchesRegularExpression('~href="https://example\.com/gece\.jpg"[^>]*tabindex="-1" aria-hidden="true" data-sansur-gizli~', $html);
        // Kapağı ilk görselin bulanık kopyası doldurur (görsel kutuyu doldurmasa da çerçeve görünmez).
        $this->assertStringContainsString('<img class="sansur-arka" src="https://example.com/gece.jpg"', $html);
        $this->assertStringContainsString('<a class="devam" href="'.route('posts.show', $adult).'">', $html);
        $this->assertStringNotContainsString('data-post-url="'.route('posts.show', $adult).'"', $html);
        $this->assertStringContainsString('data-post-url="'.route('posts.show', $plain).'"', $html);
        $this->assertStringContainsString('assets/redesign/sansur.js', $html);

        // Yazının sayfası 18+ içeriği açmayana kapalı kalır.
        $this->get(route('posts.show', $adult))
            ->assertOk()
            ->assertSee('Bu yazı yetişkin içerik barındırıyor')
            ->assertDontSee('Gece yarısının uzun metni');
    }

    public function test_members_who_enable_adult_content_see_it_without_the_cover(): void
    {
        [, $adult] = $this->content();

        $this->actingAs(User::factory()->create(['show_adult_content' => false]))
            ->get(route('posts.latest'))->assertOk()
            ->assertSee('data-censored="post-'.$adult->id.'-images"', false);

        $this->actingAs(User::factory()->create(['show_adult_content' => true]))
            ->get(route('posts.latest'))->assertOk()
            ->assertSee('Gece yarısı yazısı')
            ->assertDontSee('data-censored="post-'.$adult->id, false);
    }

    public function test_uploaded_videos_of_adult_posts_are_covered_too(): void
    {
        $channel = Channel::create(['name' => 'Video', 'slug' => 'video', 'is_active' => true]);
        $video = Post::create([
            'user_id' => User::factory()->create()->id, 'channel_id' => $channel->id, 'title' => 'Gece videosu', 'slug' => 'gece-videosu',
            'excerpt' => 'Kısa', 'body' => 'Kısa', 'video_path' => 'videos/gece.mp4', 'is_adult' => true,
            'is_published' => true, 'published_at' => now()->subMinute(),
        ]);

        $html = $this->get(route('posts.latest'))->assertOk()->getContent();
        $this->assertStringContainsString('data-censored="post-'.$video->id.'-upload"', $html);
        $this->assertMatchesRegularExpression('~<video controls playsinline preload="none"\s+tabindex="-1" data-sansur-gizli~', $html);
    }

    /** @return array{0: Channel, 1: Post, 2: Post} */
    private function content(): array
    {
        $author = User::factory()->create(['username' => 'gece-yazari']);
        $channel = Channel::create(['name' => 'Gece', 'slug' => 'gece', 'is_active' => true]);
        $long = str_repeat('Gece yarısının uzun metni bir sonraki paragrafa uzanıyor. ', 12);
        $adult = Post::create([
            'user_id' => $author->id, 'channel_id' => $channel->id, 'title' => 'Gece yarısı yazısı', 'slug' => 'gece-yarisi',
            'excerpt' => 'Kısa özet', 'body' => $long, 'cover_image' => 'https://example.com/gece.jpg', 'is_adult' => true,
            'is_published' => true, 'published_at' => now()->subMinutes(2),
        ]);
        $plain = Post::create([
            'user_id' => $author->id, 'channel_id' => $channel->id, 'title' => 'Sade yazı', 'slug' => 'sade-yazi',
            'excerpt' => 'Kısa özet', 'body' => str_repeat('Sade yazının uzun metni. ', 20), 'cover_image' => 'https://example.com/sade.jpg',
            'is_published' => true, 'published_at' => now()->subMinutes(3),
        ]);

        return [$channel, $adult, $plain];
    }
}
