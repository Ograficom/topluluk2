<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Reel;
use App\Models\User;
use App\Support\SchemaFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReelsAdvertisementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SchemaFeatures::flush();
        Storage::fake('public');
        Storage::disk('public')->put('advertisements/a.jpg', 'x');
    }

    private function ad(array $attributes = []): Advertisement
    {
        return Advertisement::create($attributes + [
            'user_id' => User::factory()->create()->id, 'advertiser_company_name' => 'Örnek A.Ş.', 'title' => 'Reels reklamı',
            'image_path' => 'advertisements/a.jpg', 'target_url' => 'https://example.com', 'button_text' => 'Satın al',
            'status' => 'approved', 'billing_type' => 'free', 'payment_status' => 'pending',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'show_in_reels' => true,
        ]);
    }

    private function form(array $attributes = []): array
    {
        return $attributes + [
            'advertiser_company_name' => 'Örnek A.Ş.', 'title' => 'Yeni reklam', 'button_text' => 'Satın al', 'placement' => 'reels',
            'starts_at' => now('Europe/Istanbul')->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now('Europe/Istanbul')->addDays(3)->format('Y-m-d\TH:i'),
        ];
    }

    private function image(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'ad').'.png';
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return new UploadedFile($path, 'reklam.png', null, null, true);
    }

    public function test_reels_page_carries_only_deliverable_reels_ads(): void
    {
        config(['redesign.enabled' => true]);
        Reel::query()->create(['platform' => 'youtube', 'external_id' => 'abcdefghijk', 'url' => 'https://www.youtube.com/shorts/abcdefghijk', 'title' => 'Video', 'published_at' => now()]);
        $ad = $this->ad();
        $this->ad(['title' => 'Akış reklamı', 'show_in_reels' => false]);
        $this->ad(['title' => 'Görselsiz reklam', 'image_path' => null]);
        $this->ad(['title' => 'Bekleyen reklam', 'status' => 'pending']);
        $this->ad(['title' => 'Biten reklam', 'ends_at' => now()->subHour()]);

        $this->get(route('reels.index'))->assertOk()
            ->assertSee('data-reel-kart-kapat', false)->assertSee(route('reels.card.open', $ad))
            ->assertDontSee(route('advertisements.impression', $ad))->assertDontSee('storage/advertisements')
            ->assertSee('Reels reklamı')->assertSee('Satın al')
            ->assertDontSee('Akış reklamı')->assertDontSee('Görselsiz reklam')->assertDontSee('Bekleyen reklam')->assertDontSee('Biten reklam');
        $this->postJson(route('reels.card.seen', $ad))->assertSuccessful();
        $this->get(route('reels.card.image', $ad))->assertOk();
        $this->get(route('reels.card.open', $ad))->assertRedirect('https://example.com');
        $this->assertSame(1, (int) $ad->fresh()->impressions);
    }

    public function test_advertiser_can_choose_reels_and_must_add_an_image(): void
    {
        config(['redesign.enabled' => true]);
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('advertisements.create'))->assertOk()->assertSee('Reels içi reklam');

        $this->post(route('advertisements.store'), $this->form())->assertSessionHasErrors('image');
        $this->post(route('advertisements.store'), $this->form(['image' => $this->image(), 'html_code' => '<b>x</b>']))->assertSessionHasNoErrors();
        $ad = Advertisement::query()->sole()->fresh();
        $this->assertTrue($ad->show_in_reels);
        $this->assertFalse($ad->show_in_feed);
        $this->assertFalse($ad->show_in_sidebar_widget);
        $this->assertNull($ad->html_code);

        $this->get(route('advertisements.edit', $ad))->assertOk()->assertSee('Reels içi reklam');
        $this->put(route('advertisements.update', $ad), $this->form(['remove_image' => 1]))->assertSessionHasErrors('image');
        $this->put(route('advertisements.update', $ad), $this->form(['placement' => 'site']))->assertSessionHasNoErrors();
        $ad->refresh();
        $this->assertFalse($ad->show_in_reels);
        $this->assertTrue($ad->show_in_feed);
    }

    public function test_site_ads_keep_their_default_placements(): void
    {
        config(['redesign.enabled' => true]);
        $this->actingAs(User::factory()->create())->post(route('advertisements.store'), $this->form(['placement' => 'site']))->assertSessionHasNoErrors();
        $ad = Advertisement::query()->sole()->fresh();
        $this->assertFalse($ad->show_in_reels);
        $this->assertTrue($ad->show_in_feed);
    }
}
