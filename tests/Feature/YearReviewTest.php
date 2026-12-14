<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Support\NewYearMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YearReviewTest extends TestCase
{
    use RefreshDatabase;

    private function saveReview(array $overrides): void
    {
        $site = SiteSetting::current() ?? new SiteSetting();
        $site->id = 1;
        $site->setAttribute('new_year_settings', json_encode($overrides, JSON_THROW_ON_ERROR));
        $site->save();
    }

    public function test_review_uses_saved_content_even_when_seasonal_mode_is_disabled(): void
    {
        $this->saveReview([
            'enabled' => false,
            'review_enabled' => true,
            'review_title' => 'Yıllık değerlendirme testi',
            'review_intro' => 'Özel giriş yazısı',
            'review_stats' => [['value' => '42', 'label' => 'Deneme istatistiği']],
            'review_milestones' => [['date' => '2026-11-25', 'period' => 'Kasım', 'title' => 'Yeni özellik', 'description' => 'Gelişme açıklaması']],
            'review_closing' => 'Özel kapanış mesajı',
        ]);

        $this->get(route('year-review.2026'))
            ->assertOk()
            ->assertSee('Yıllık değerlendirme testi')
            ->assertSee('Özel giriş yazısı')
            ->assertSee('Deneme istatistiği')
            ->assertSee('25 Kasım')
            ->assertSee('Yeni özellik')
            ->assertSee('Özel kapanış mesajı');
    }

    public function test_unpublished_review_is_not_accessible(): void
    {
        $this->saveReview(['review_enabled' => false]);
        $this->get(route('year-review.2026'))->assertNotFound();
    }

    public function test_old_settings_receive_review_defaults(): void
    {
        $this->saveReview(['snow' => false]);
        $settings = NewYearMode::settings(SiteSetting::current());

        $this->assertFalse($settings['snow']);
        $this->assertTrue($settings['review_enabled']);
        $this->assertSame([], $settings['review_stats']);
    }

    public function test_signed_in_member_sees_their_real_year_and_guests_get_an_invite(): void
    {
        $this->withoutVite();
        $user = \App\Models\User::factory()->create();
        \App\Models\Post::create(['user_id' => $user->id, 'title' => 'Yılın yazısı', 'slug' => 'yilin-yazisi', 'excerpt' => 'Özet', 'body' => 'Metin', 'is_published' => true, 'published_at' => \Carbon\Carbon::create(2026, 6, 1, 12), 'audience' => 'public', 'views' => 42]);

        \App\Models\Channel::create(['name' => 'Tarih', 'slug' => 'tarih', 'is_active' => true]);
        $this->get('/2026-yil-ozeti')->assertOk()->assertSee('Kendi yılını gör')->assertSee('<span>Kanal</span>', false);
        \Illuminate\Support\Facades\Cache::flush();
        $this->actingAs($user)->get('/2026-yil-ozeti')->assertOk()
            ->assertSee('Senin 2026’n')
            ->assertSee('42')
            ->assertSee('Yılın yazısı')
            ->assertSee('Yeni Ses');
    }
}
