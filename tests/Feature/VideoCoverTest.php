<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoCoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_video_cover_is_used_as_poster_in_both_designs(): void
    {
        foreach (['posts._media', 'redesign.posts._media'] as $view) {
            $post = new Post([
                'title' => 'Video',
                'cover_image' => 'https://example.com/poster.jpg',
                'video_url' => 'https://example.com/video.mp4',
            ]);
            $html = view($view, ['post' => $post])->render();
            $this->assertStringContainsString('data-player-poster="https://example.com/poster.jpg"', $html);
            $this->assertStringNotContainsString('href="https://example.com/poster.jpg"', $html);

            $post->video_url = null;
            $post->video_path = 'videos/video.mp4';
            $html = view($view, ['post' => $post])->render();
            $this->assertStringContainsString('poster="https://example.com/poster.jpg"', $html);
            $this->assertStringNotContainsString('href="https://example.com/poster.jpg"', $html);

            $post->video_path = null;
            $html = view($view, ['post' => $post])->render();
            $this->assertStringContainsString('href="https://example.com/poster.jpg"', $html);
        }
    }

    public function test_external_video_without_cover_keeps_existing_player(): void
    {
        $post = new Post(['title' => 'Video', 'video_url' => 'https://example.com/video.mp4']);
        foreach (['posts._media', 'redesign.posts._media'] as $view) {
            $html = view($view, ['post' => $post])->render();
            $this->assertStringContainsString('data-player-url="https://example.com/video.mp4"', $html);
            $this->assertStringNotContainsString('data-player-poster=', $html);
        }
    }
}
