<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostPinTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_pin_one_post_and_unpin_it(): void
    {
        $owner = User::factory()->create();
        $first = Post::create(['user_id' => $owner->id, 'title' => 'First', 'slug' => 'first-pin-test', 'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true, 'published_at' => now()->subMinute()]);
        $second = Post::create(['user_id' => $owner->id, 'title' => 'Second', 'slug' => 'second-pin-test', 'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true, 'published_at' => now()->subMinute()]);
        $this->actingAs(User::factory()->create())->post(route('posts.pin', $first))->assertForbidden();
        $this->actingAs($owner)->post(route('posts.pin', $first))->assertRedirect();
        $this->assertNotNull($first->fresh()->pinned_at);
        $this->post(route('posts.pin', $second))->assertRedirect();
        $this->assertNull($first->fresh()->pinned_at);
        $this->assertNotNull($second->fresh()->pinned_at);
        $this->post(route('posts.pin', $second))->assertRedirect();
        $this->assertNull($second->fresh()->pinned_at);
    }

    public function test_active_pro_can_pin_three_posts_and_replaces_the_oldest(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['pro_until' => now()->addMonth()])->save();
        $this->actingAs($owner);

        $posts = collect(range(1, 4))->map(fn ($number) => Post::create([
            'user_id' => $owner->id, 'title' => "Pro pin {$number}", 'slug' => "pro-pin-{$number}",
            'excerpt' => 'Text', 'body' => 'Text', 'is_published' => true, 'published_at' => now()->subMinute(),
        ]));

        foreach ($posts as $index => $post) {
            $this->travel(1)->seconds();
            $this->post(route('posts.pin', $post))->assertRedirect();
            $this->assertSame(min($index + 1, 3), Post::query()->where('user_id', $owner->id)->whereNotNull('pinned_at')->count());
        }

        $this->assertNull($posts[0]->fresh()->pinned_at);
        foreach ($posts->slice(1) as $post) {
            $this->assertNotNull($post->fresh()->pinned_at);
        }
        $this->post(route('posts.pin', $posts[2]))->assertRedirect();
        $this->assertNull($posts[2]->fresh()->pinned_at);
        $this->assertNotNull($posts[1]->fresh()->pinned_at);
        $this->assertNotNull($posts[3]->fresh()->pinned_at);

        $owner->forceFill(['pro_until' => now()->subDay()])->save();
        $this->post(route('posts.pin', $posts[0]))->assertRedirect();
        $this->assertSame(1, Post::query()->where('user_id', $owner->id)->whereNotNull('pinned_at')->count());
        $this->assertNotNull($posts[0]->fresh()->pinned_at);
    }
}
