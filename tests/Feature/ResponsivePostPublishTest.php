<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    public function test_upload_errors_explain_the_failed_field_and_size_in_turkish(): void
    {
        $user = User::factory()->create();
        $fields = ['title' => 'Örnek gönderi', 'excerpt' => 'Özet', 'body' => 'İçerik'];

        $this->actingAs($user)->post(route('posts.store'), [
            ...$fields,
            'cover_image' => UploadedFile::fake()->image('cover.jpg')->size(5121),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cover_image.0', 'Kapak görseli en fazla 5 MB olabilir.');

        $this->post(route('posts.store'), [
            ...$fields,
            'video_file' => UploadedFile::fake()->create('video.mp4', 102401, 'video/mp4'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.video_file.0', 'Video en fazla 100 MB olabilir.');

        $this->assertDatabaseMissing('posts', ['title' => $fields['title']]);
    }

    public function test_ajax_edit_returns_saved_confirmation_and_preserves_post_on_error(): void
    {
        $user = User::factory()->create();
        $post = Post::create([
            'user_id' => $user->id,
            'title' => 'Önceki başlık',
            'slug' => 'onceki-baslik',
            'excerpt' => 'Özet',
            'body' => 'İçerik',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $this->actingAs($user)->patchJson(route('posts.update', $post), [
            'title' => '', 'excerpt' => 'Özet', 'body' => 'İçerik',
        ])->assertUnprocessable()->assertJsonPath('errors.title.0', 'Gönderi başlığını yazın.');

        $this->assertSame('Önceki başlık', $post->fresh()->title);

        $this->patchJson(route('posts.update', $post), [
            'title' => 'Yeni başlık', 'excerpt' => 'Özet', 'body' => 'Güncel içerik',
        ])->assertOk()->assertJsonPath('saved', true)
            ->assertJsonPath('message', 'Gönderiniz güncellendi.');

        $this->assertSame('Yeni başlık', $post->fresh()->title);
        $this->assertSame('onceki-baslik', $post->fresh()->slug);
        $this->get('/posts/onceki-baslik')->assertOk()->assertSee('Yeni başlık');
    }
}
