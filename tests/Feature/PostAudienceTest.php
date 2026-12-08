<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostAudienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_friends_posts_are_visible_only_to_the_author_and_mutual_followers(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();
        $owner->following()->attach($friend->id);
        $friend->following()->attach($owner->id);
        $stranger->following()->attach($owner->id);
        $channel = Channel::create(['name' => 'Audience', 'slug' => 'audience-test', 'is_active' => true]);
        $post = Post::create([
            'user_id' => $owner->id, 'channel_id' => $channel->id,
            'title' => 'Friends only sample', 'slug' => 'friends-only-sample',
            'body' => 'Private sample text', 'excerpt' => 'Private sample text',
            'audience' => 'friends', 'is_published' => true, 'published_at' => now()->subMinute(),
        ]);

        $this->assertFalse(Post::query()->published()->whereKey($post->id)->exists());
        $this->get(route('posts.show', $post))->assertNotFound();
        $this->actingAs($stranger);
        $this->assertFalse(Post::query()->published()->whereKey($post->id)->exists());
        $this->get(route('posts.show', $post))->assertNotFound();
        $this->actingAs($friend);
        $this->assertTrue(Post::query()->published()->whereKey($post->id)->exists());
        $this->get(route('posts.show', $post))->assertOk();
        $this->actingAs($owner);
        $this->assertTrue(Post::query()->published()->whereKey($post->id)->exists());
        $this->get(route('posts.show', $post))->assertOk();
    }

    public function test_audience_is_available_for_new_and_existing_posts(): void
    {
        $author = User::factory()->create();
        $this->actingAs($author)->get(route('posts.create'))
            ->assertOk()->assertSee('data-post-audience-trigger', false);
        $post = Post::create([
            'user_id' => $author->id, 'title' => 'Audience editor test',
            'slug' => 'audience-editor-test', 'excerpt' => 'Text', 'body' => 'Text',
            'audience' => 'friends', 'is_published' => true, 'published_at' => now()->subMinute(),
        ]);
        $this->get(route('posts.edit', $post))->assertOk()
            ->assertSee('data-post-audience-trigger', false)
            ->assertSee('name="audience" value="friends"', false);
    }
}
