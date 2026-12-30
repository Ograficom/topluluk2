<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportPostsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $posts = array_map(fn (int $i) => [
            'title' => "Deneme yazısı {$i}", 'channel' => 'Uzay Denemesi', 'channel_description' => 'Açıklama',
            'meta_description' => "SEO açıklaması {$i}", 'tags' => ['bir', 'iki'], 'sources' => ['Kaynak | https://example.com'],
            'image_url' => "https://img.example.com/{$i}.png", 'image_name' => 'deneme-gorseli', 'image_alt' => 'Alt metin', 'image_caption' => 'Alt yazı',
            'body' => ["Giriş <b>{$i}</b>", ['h' => 'Başlık'], 'Devamı'],
        ], [1, 2, 3]);
        $this->file = database_path('content/test-import.json');
        file_put_contents($this->file, json_encode(['posts' => $posts]));
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_posts_are_published_scheduled_and_not_duplicated(): void
    {
        Http::fake(['*' => Http::response(base64_decode(self::PNG))]);
        $user = User::factory()->create(['username' => 'ografi-ai', 'timezone' => 'Europe/Istanbul']);

        $this->artisan('posts:import', ['file' => 'test-import.json', '--now' => 1, '--per-day' => 1])->assertSuccessful();

        $this->assertSame(3, Post::query()->count());
        $first = Post::query()->where('title', 'Deneme yazısı 1')->firstOrFail();
        $this->assertTrue($first->published_at->lte(now()));
        $this->assertTrue($first->ai_generated);
        $this->assertSame('SEO açıklaması 1', $first->meta_description);
        $this->assertSame('Uzay Denemesi', $first->channel->name);
        $this->assertStringContainsString('deneme-gorseli', $first->media[0]);
        Storage::disk('public')->assertExists($first->media[0]);
        $this->assertStringNotContainsString('<b>', $first->body);
        $times = Post::query()->where('published_at', '>', now())->orderBy('published_at')->get()->map(fn ($post) => $post->published_at->copy()->setTimezone('Europe/Istanbul'));
        $this->assertCount(2, $times);
        $this->assertSame(['09:00', '09:00'], $times->map->format('H:i')->all());
        $this->assertSame(1, (int) $times[0]->copy()->startOfDay()->diffInDays($times[1]->copy()->startOfDay()));

        $this->artisan('posts:import', ['file' => 'test-import.json'])->assertSuccessful();
        $this->assertSame(3, Post::query()->count());
        $this->get(route('posts.show', $first))->assertOk()
            ->assertSee('Bu içerik yapay zekâ ile hazırlanmıştır.')->assertSee('SEO açıklaması 1');
        $this->assertSame($user->id, $first->user_id);
    }

    public function test_utc_account_is_moved_to_turkey_time_once(): void
    {
        $this->travelTo('2026-12-30 06:15:00');
        Http::fake(['*' => Http::response(base64_decode(self::PNG))]);
        $user = User::factory()->create(['username' => 'ografi-ai', 'timezone' => 'UTC']);
        foreach (['bekleyen' => '2026-12-30 09:00:00', 'sonraki' => '2026-12-31 21:00:00'] as $slug => $at) {
            Post::create(['user_id' => $user->id, 'title' => $slug, 'slug' => $slug, 'excerpt' => 'Özet', 'body' => 'Metin',
                'is_published' => true, 'published_at' => $at, 'publication_announcement_pending' => true]);
        }

        $this->artisan('posts:import', ['file' => 'test-import.json'])->assertSuccessful();

        $this->assertSame('Europe/Istanbul', $user->fresh()->timezone);
        $at = fn (string $title) => Post::query()->where('title', $title)->firstOrFail()->published_at->format('Y-m-d H:i');
        $this->assertSame('2026-12-30 06:00', $at('bekleyen'));
        $this->assertSame('2026-12-31 18:00', $at('sonraki'));
        $this->assertSame('2027-01-01 06:00', $at('Deneme yazısı 1'));

        $this->artisan('posts:import', ['file' => 'test-import.json'])->assertSuccessful();
        $this->assertSame('2026-12-31 18:00', $at('sonraki'));
    }

    public function test_new_channel_gets_its_avatar_in_the_same_run(): void
    {
        Http::fake(['*' => Http::response(base64_decode(self::PNG))]);
        User::factory()->create(['username' => 'ografi-ai']);
        $data = json_decode(file_get_contents($this->file), true);
        $data['channels'] = ['uzay-denemesi' => 'doga.webp'];
        file_put_contents($this->file, json_encode($data));

        $this->artisan('posts:import', ['file' => 'test-import.json'])->assertSuccessful();

        $this->assertNotEmpty(\App\Models\Channel::query()->where('slug', 'uzay-denemesi')->firstOrFail()->image_path);
    }

    public function test_post_without_image_is_not_added_and_dry_run_saves_nothing(): void
    {
        User::factory()->create(['username' => 'ografi-ai']);
        Http::fake(['*' => Http::response('yok', 403)]);
        $this->artisan('posts:import', ['file' => 'test-import.json', '--dry-run' => true])->assertSuccessful();
        $this->artisan('posts:import', ['file' => 'test-import.json', '--now' => 3])->assertFailed();
        $this->assertSame(0, Post::query()->count());
    }

    public function test_editing_keeps_seo_description_when_field_is_missing(): void
    {
        $user = User::factory()->create();
        $post = Post::create(['user_id' => $user->id, 'title' => 'Yazı', 'slug' => 'yazi', 'excerpt' => 'Özet', 'body' => 'Metin', 'meta_description' => 'Panelden girilen', 'is_published' => true, 'published_at' => now()]);
        $this->actingAs($user)->patch(route('posts.update', $post), ['title' => 'Yazı', 'excerpt' => 'Özet', 'body' => 'Metin'])->assertSessionHasNoErrors();
        $this->assertSame('Panelden girilen', $post->fresh()->meta_description);
        $this->patch(route('posts.update', $post), ['title' => 'Yazı', 'excerpt' => 'Özet', 'body' => 'Metin', 'meta_description' => 'Yeni', 'ai_content_disclosure' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Yeni', $post->fresh()->meta_description);
        $this->assertTrue($post->fresh()->ai_generated);
    }

    public function test_missing_channel_avatars_are_added_but_existing_ones_are_kept(): void
    {
        User::factory()->create(['username' => 'ografi-ai']);
        $new = \App\Models\Channel::create(['name' => 'Uzay', 'slug' => 'uzay', 'is_active' => true]);
        $old = \App\Models\Channel::create(['name' => 'Teknoloji', 'slug' => 'teknoloji', 'is_active' => true, 'image_path' => 'channels/eski.png']);
        $this->artisan('posts:import', ['file' => 'kategoriler-01.json'])->assertSuccessful();
        Storage::disk('public')->assertExists($new->fresh()->image_path);
        $this->assertSame('channels/eski.png', $old->fresh()->image_path);
    }

    public function test_account_avatar_is_added_once_and_never_replaced(): void
    {
        $user = User::factory()->create(['username' => 'ografi-ai', 'avatar_path' => null]);
        $this->artisan('posts:import', ['file' => 'hesap-01.json'])->assertSuccessful();
        $path = $user->fresh()->avatar_path;
        Storage::disk('public')->assertExists($path);
        $this->artisan('posts:import', ['file' => 'hesap-01.json'])->assertSuccessful();
        $this->assertSame($path, $user->fresh()->avatar_path);
    }
}
