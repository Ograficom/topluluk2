<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostReaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Yeni tasarımın ikinci turu: sol sütunun Hizmetler bölümü ve uygulama QR kodu, telefonun hesap sayfası, dtf gibi yorum
 * alanı ve yorumlar, kapak fotoğrafı, sitenin kendi doğrulama rozeti, yapısal verinin @context anahtarı ve yazı sayfasındaki
 * yüzen hap (dtf gibi).
 */
class RedesignSecondRoundTest extends TestCase
{
    use RefreshDatabase;

    public function test_left_column_shows_services_pages_and_the_app_qr_code(): void
    {
        config(['redesign.enabled' => true]);
        $this->content();

        $this->get('/')
            ->assertOk()
            ->assertSee('Hizmetler')
            ->assertSee('Santral')
            ->assertSee('href="'.route('pro.index').'"', false)
            ->assertSee('>PRO</span>', false)
            ->assertDontSee('>Bloglar<', false)
            ->assertSee(route('redesign.app'), false)
            ->assertSee('Uygulamamızı yüklemek için QR kod.');
    }

    public function test_santral_can_be_disabled_and_reenabled_by_an_admin(): void
    {
        config(['redesign.enabled' => true]);
        $this->content();
        $settings = \App\Models\SantralPageSetting::current();
        $settings->update(['hero_title' => 'Korunacak Santral başlığı']);

        $this->get(route('santral'))->assertOk();
        $this->get('/')->assertOk()->assertSee('href="'.route('santral').'"', false);

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $page = \Livewire\Livewire::test(\App\Filament\Pages\SantralPage::class)
            ->assertSet('santralEnabled', true)
            ->call('toggleSantral')
            ->assertSet('santralEnabled', false);
        $this->assertFalse(\App\Models\SantralPageSetting::isPublicEnabled());
        $this->get(route('santral'))->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('href="'.route('santral').'"', false);

        $page->call('toggleSantral')->assertSet('santralEnabled', true);
        $this->assertTrue(\App\Models\SantralPageSetting::isPublicEnabled());
        $this->assertSame('Korunacak Santral başlığı', $settings->fresh()->hero_title);
        $this->get(route('santral'))->assertOk();
    }

    public function test_a_service_without_its_page_is_shown_to_admins_only(): void
    {
        config(['redesign.enabled' => true, 'redesign.services' => [
            ['name' => 'Shop', 'route' => 'yok-boyle-bir-rota', 'path' => '/shop', 'icon' => 'shopping-bag', 'note' => null],
        ]]);
        $this->content();

        $this->get('/')->assertOk()->assertDontSee('Yakında');
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/')->assertOk()->assertSee('Yakında');
    }

    public function test_app_link_sends_phones_to_their_store(): void
    {
        config(['redesign.app' => ['android' => 'https://play.example/ografi', 'ios' => 'https://apps.example/ografi']]);

        $this->get(route('redesign.app'))->assertRedirect('https://play.example/ografi');
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)')
            ->get(route('redesign.app'))->assertRedirect('https://apps.example/ografi');
    }

    public function test_post_page_has_the_new_comment_field_and_comment_rows(): void
    {
        config(['redesign.enabled' => true]);
        [$user, , $post] = $this->content();

        $this->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('class="yorum-alan misafir"', false)
            ->assertSee('Yanıtla');

        $this->actingAs($user)->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('data-r6-yorum-formu', false)
            ->assertSee('data-r6-gif-ac', false)
            ->assertSee('class="tepkiler yorum-tepki"', false)
            ->assertSee('data-r6-hesap-ac', false);
    }

    public function test_cover_photo_is_uploaded_shown_and_removed(): void
    {
        config(['redesign.enabled' => true]);
        Storage::fake('public');
        $user = User::factory()->create(['username' => 'kapakli', 'full_name' => 'Kapaklı Blog']);
        $form = ['full_name' => 'Kapaklı Blog', 'username' => 'kapakli'];

        $this->actingAs($user)->patch(route('settings.profile.update'), $form + [
            'cover' => UploadedFile::fake()->image('kapak.jpg', 1280, 400),
        ])->assertRedirect();

        $path = $user->fresh()->cover_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->get(route('profiles.show', 'kapakli'))->assertOk()->assertSee('kapak resimli', false)->assertSee($path, false);

        $this->patch(route('settings.profile.update'), $form + ['delete_cover' => '1'])->assertRedirect();
        $this->assertNull($user->fresh()->cover_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_verified_company_shows_the_sites_own_badge(): void
    {
        config(['redesign.enabled' => true]);
        User::factory()->create(['username' => 'sirket', 'is_company' => true, 'is_company_verified' => true]);

        $this->get(route('profiles.show', 'sirket'))->assertOk()->assertSee('assets/img/icons/company-verify.svg', false);
    }

    public function test_post_page_has_the_floating_bar_like_dtf(): void
    {
        config(['redesign.enabled' => true]);
        [$user, , $post] = $this->content();
        foreach (['❤️', '🔥'] as $emoji) {
            PostReaction::create(['post_id' => $post->id, 'user_id' => User::factory()->create()->id, 'type' => 'like', 'emoji' => $emoji]);
        }
        $bar = function ($response): string {
            preg_match('~<div class="yuzen" data-r6-yuzen>(.*?)</div>\s*</div>~s', $response->getContent(), $match);

            return $match[1] ?? '';
        };

        $guest = $bar($this->get(route('posts.show', $post))->assertOk());
        $this->assertNotSame('', $guest);
        $this->assertStringContainsString('href="'.route('login').'"', $guest);
        $this->assertStringContainsString('Favorilere eklemek için giriş yap', $guest);
        $this->assertStringNotContainsString('data-r6-yuzen-kalp', $guest);

        $member = $bar($this->actingAs($user)->get(route('posts.show', $post))->assertOk());
        $this->assertMatchesRegularExpression('~data-r6-yuzen-kalp[^>]*>.*?</i>2</button>~s', $member);
        $this->assertStringContainsString('data-r6-yuzen-kalp="'.\App\Support\CustomReactions::tokenFor('❤️').'"', $member);
        $this->assertMatchesRegularExpression('~#comments"[^>]*>.*?</i>1</a>~s', $member);
        $order = array_map(fn ($text) => strpos($member, $text), ['Bağlantıyı kopyala', "Telegram'da paylaş", 'Favorilere ekle', 'Yorumla yeniden paylaş']);
        $this->assertNotContains(false, $order);
        $this->assertSame($order, array_values(collect($order)->sort()->all()));
        $this->assertStringContainsString('data-r6-yuzen-kaydet', $member);

        $this->get(route('posts.index'))->assertOk()->assertDontSee('data-r6-yuzen', false);
    }

    public function test_structured_data_keeps_its_context_key(): void
    {
        [, , $post] = $this->content();

        foreach ([false, true] as $enabled) {
            config(['redesign.enabled' => $enabled]);
            $this->get(route('posts.show', $post))
                ->assertOk()
                ->assertSee('"@context":"https://schema.org"', false)
                ->assertDontSee('__contextArgs', false);
        }
    }

    private function content(): array
    {
        $user = User::factory()->create(['name' => 'Ografi Yazar', 'username' => 'ografi-yazar']);
        $channel = Channel::create(['name' => 'Yerel Haber', 'slug' => 'yerel-haber', 'is_active' => true]);
        $post = Post::create([
            'user_id' => $user->id,
            'channel_id' => $channel->id,
            'title' => 'DOSYA HABER: Karadeniz’i Tehdit Eden Riskler',
            'slug' => 'dosya-haber-karadeniz',
            'excerpt' => 'İklim değişikliği, kirlilik ve aşırı avlanma Karadeniz ekosistemini tehdit ediyor.',
            'body' => json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Karadeniz’de aşırı avlanma sürüyor.']]]]),
            'tags' => ['haber'],
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);
        Comment::create(['post_id' => $post->id, 'user_id' => $user->id, 'body' => 'İlk yorum']);

        return [$user, $channel, $post];
    }
}
