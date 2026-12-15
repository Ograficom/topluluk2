<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Notifications\SiteActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewPostMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_yeni_yazi_epostasi_yazi_kartini_gosterir(): void
    {
        $author = User::factory()->create(['name' => 'Yazar Enes']);
        $reader = User::factory()->create();
        $post = Post::create(['user_id' => $author->id, 'title' => 'Nenet Türkleri', 'slug' => 'nenet-turkleri', 'excerpt' => 'Sibirya tundrasının ren geyiği çobanları.', 'body' => 'Yazı içeriği.', 'audience' => 'public', 'is_published' => true, 'published_at' => now()->subMinute()]);

        $html = (new SiteActivityNotification('Yeni yazı yayınlandı', 'Yazar Enes yeni bir yazı yayınladı: Nenet Türkleri', route('posts.show', $post), null, 'posts', 'Yazar Enes', null, $post->id))
            ->toMail($reader)->render();

        $this->assertStringContainsString('Yazar Enes yeni bir yazı yayınladı', $html);
        $this->assertStringContainsString('Nenet Türkleri', $html);
        $this->assertStringContainsString('Sibirya tundrasının ren geyiği çobanları.', $html);
        $this->assertStringNotContainsString('Hesabında yeni bir etkinlik var.', $html);
    }

    public function test_ozet_yoksa_bildirim_metni_gosterilir(): void
    {
        $reader = User::factory()->create();

        $html = (new SiteActivityNotification('Yeni yorum', 'Ali yazına yorum yaptı', '/posts/x', null, 'replies'))->toMail($reader)->render();

        $this->assertStringContainsString('Ali yazına yorum yaptı', $html);
        $this->assertStringNotContainsString('Hesabında yeni bir etkinlik var.', $html);
    }
}
