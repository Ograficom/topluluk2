<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PostViewStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_real_views_are_visible_to_every_reader(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = Post::create([
            'user_id' => $author->id, 'title' => 'Public test preview', 'slug' => 'public-test-preview',
            'excerpt' => 'Text', 'body' => 'Text', 'views' => 330,
            'is_published' => true, 'published_at' => now()->subMinute(),
            'audience' => 'public',
        ]);

        $assertPreview = function ($response): void {
            $response->assertOk()
                ->assertDontSee('Test dahil')
                ->assertSee('data-post-stat="views">330</dd>', false)
                ->assertDontSee('data-post-stat="real_views"', false)
                ->assertDontSee('data-post-stat="test_views"', false);
        };

        $assertPreview($this->get(route('posts.index')));
        $assertPreview($this->actingAs($reader)->get(route('posts.index')));
        $assertPreview($this->actingAs($author)->get(route('posts.index')));
        $this->assertSame(330, (int) $post->fresh()->views);
    }

    public function test_simulator_tables_are_removed(): void
    {
        $this->assertFalse(Schema::hasTable('post_view_test_counts'));
        $this->assertFalse(Schema::hasTable('post_view_test_settings'));
    }
}
