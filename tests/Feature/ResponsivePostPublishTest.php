<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResponsivePostPublishTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajax_publish_confirms_saved_post_and_redirect_url(): void
    {
        $user = User::factory()->create();
        $channel = Channel::create(['name' => 'Gezi', 'slug' => 'gezi', 'is_active' => true]);
        $fields = ['title' => 'Yeni gönderi', 'excerpt' => 'Özet', 'body' => 'Yayınlanacak içerik.', 'channel_id' => $channel->id];

        $this->actingAs($user)->postJson(route('posts.store'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'body']);

        $response = $this->postJson(route('posts.store'), $fields)->assertCreated()
            ->assertJsonPath('saved', true);
        $post = Post::query()->where('title', $fields['title'])->sole();
        $response->assertJsonPath('redirect', route('posts.show', $post));
        $this->assertTrue($post->is_published);
        $this->assertEquals($user->id, $post->user_id);
    }
}
