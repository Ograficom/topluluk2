<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedLcpImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_first_feed_image_gets_high_fetch_priority_and_skeleton_reveals_early(): void
    {
        $this->withoutVite();
        Storage::fake('public');
        $channel = Channel::create(['name' => 'Görseller', 'slug' => 'gorseller', 'is_active' => true]);
        foreach (['bir', 'iki', 'uc'] as $i => $slug) {
            UploadedFile::fake()->image("$slug.png")->storeAs('posts', "$slug.png", 'public');
            Post::create([
                'channel_id' => $channel->id, 'title' => "Yazı $slug", 'slug' => "yazi-$slug",
                'excerpt' => 'Kısa', 'body' => 'Metin', 'tags' => ['x'], 'is_published' => true,
                'published_at' => now()->subMinutes($i + 1), 'cover_image' => "posts/$slug.png",
            ]);
        }

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'fetchpriority="high"'));
        $this->assertStringContainsString('window.r6SkeletonReveal?.()', $html);
        $this->assertLessThan(strpos($html, 'assets/js/app'), strpos($html, 'window.r6SkeletonReveal?.()'));
    }
}
