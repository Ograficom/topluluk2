<?php

namespace Tests\Feature;

use App\Filament\Pages\AdvertisementManager;
use App\Models\Advertisement;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdvertisementCreationToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_disable_and_enable_new_advertisement_requests(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();
        $this->assertTrue(SiteSetting::advertisementCreationEnabled());

        $this->actingAs($admin);
        $page = Livewire::test(AdvertisementManager::class)
            ->assertSet('advertisementCreationEnabled', true)
            ->call('toggleAdvertisementCreation')
            ->assertSet('advertisementCreationEnabled', false);

        $this->assertFalse(SiteSetting::advertisementCreationEnabled());

        $this->actingAs($member);
        $this->get(route('advertisements.create'))->assertNotFound();
        $this->post(route('advertisements.store'), [])->assertNotFound();
        $this->assertSame(0, Advertisement::query()->count());
        $this->get(route('advertisements.index'))->assertOk();

        $this->actingAs($admin);
        $page->call('toggleAdvertisementCreation')
            ->assertSet('advertisementCreationEnabled', true);
        $this->assertTrue(SiteSetting::advertisementCreationEnabled());

        $this->actingAs($member);
        $this->get(route('advertisements.create'))->assertOk();
    }
}
