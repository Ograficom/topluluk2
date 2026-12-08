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
}
