<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Services\PostViewTestSimulator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostViewTestSimulatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_synthetic_views_are_isolated_and_disabled_by_default(): void
    {
        $author = User::factory()->create();
        $post = Post::create([
            'user_id' => $author->id, 'title' => 'Test post', 'slug' => 'simulation-post',
            'excerpt' => 'Text', 'body' => 'Text', 'views' => 272,
            'is_published' => true, 'published_at' => now()->subMinute(),
            'audience' => 'public',
        ]);
        $draft = Post::create([
            'user_id' => $author->id, 'title' => 'Draft', 'slug' => 'simulation-draft',
            'excerpt' => 'Text', 'body' => 'Text', 'is_published' => false,
        ]);
        $private = Post::create([
            'user_id' => $author->id, 'title' => 'Friends', 'slug' => 'simulation-friends',
            'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true, 'published_at' => now()->subMinute(),
            'audience' => 'friends',
        ]);
        $simulator = app(PostViewTestSimulator::class);
        $this->assertSame(0, $simulator->run());
        DB::table('post_view_test_settings')->where('id', 1)->update(['minimum' => 5, 'maximum' => 5]);
        $this->assertSame(1, $simulator->run(true));
        $this->assertDatabaseHas('post_view_test_counts', ['post_id' => $post->id, 'simulated_views' => 5]);
        $this->assertDatabaseMissing('post_view_test_counts', ['post_id' => $draft->id]);
        $this->assertDatabaseMissing('post_view_test_counts', ['post_id' => $private->id]);
        $this->assertSame(272, (int) $post->fresh()->views);
        DB::table('post_view_test_settings')->where('id', 1)->update(['enabled' => true]);
        $this->assertSame(0, $simulator->run());
        $this->travel(16)->minutes();
        $this->assertSame(1, $simulator->run());
        $this->assertDatabaseHas('post_view_test_counts', ['post_id' => $post->id, 'simulated_views' => 10]);
        $this->assertSame(10, \App\Support\ViewerState::testViewCount($post->fresh()));
        $this->assertSame(282, (int) $post->fresh()->views + \App\Support\ViewerState::testViewCount($post->fresh()));
        $this->assertSame(0, \App\Support\ViewerState::testViewCount($private->fresh()));
        $this->assertSame(272, (int) $post->fresh()->views);
    }
}
