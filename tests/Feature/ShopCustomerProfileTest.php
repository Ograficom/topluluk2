<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShopCustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    private string $addressPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->addressPath = tempnam(sys_get_temp_dir(), 'shop-address-');
        config(['shop.address_catalog_path' => $this->addressPath]);
        file_put_contents($this->addressPath, json_encode(['provinces' => [
            6 => ['id' => 6, 'name' => 'Ankara', 'districts' => [
                1872 => ['id' => 1872, 'name' => 'Akyurt', 'neighborhoods' => [
                    1914 => ['id' => 1914, 'name' => 'Atatürk Mahallesi'],
                ]],
            ]],
        ]]));
    }

    protected function tearDown(): void
    {
        if (isset($this->addressPath)) @unlink($this->addressPath);
        parent::tearDown();
    }


    public function test_customer_data_is_private_and_can_be_saved_and_deleted(): void
    {
        config(['shop.enabled' => true]);
        $url = route('shop.customer.show');
        $this->getJson($url)->assertUnauthorized();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $data = [
            'first_name' => 'Deneme', 'last_name' => 'Müşteri', 'phone' => '05001234567',
            'province_id' => 6, 'district_id' => 1872, 'neighborhood_id' => 1914, 'address' => 'Örnek adres No 10',
            'postal_code' => '06000',
        ];
        $this->actingAs($user)->getJson($url)->assertOk()->assertJsonPath('saved', false);
        $this->patchJson(route('shop.customer.update'), $data + ['email' => 'changed@example.test', 'user_id' => $other->id])
            ->assertOk()->assertJsonPath('saved', true)->assertJsonPath('profile.email', $user->email);
        $this->assertEquals($data + ['province' => 'Ankara', 'district' => 'Akyurt', 'neighborhood' => 'Atatürk Mahallesi'], $user->fresh()->shop_customer_profile);
        $this->assertStringNotContainsString($data['address'], DB::table('users')->where('id', $user->id)->value('shop_customer_profile'));
        $this->assertArrayNotHasKey('shop_customer_profile', $user->fresh()->toArray());
        $this->actingAs($other)->getJson($url)->assertOk()->assertJsonPath('saved', false)->assertJsonMissing(['address' => $data['address']]);
        $this->actingAs($user)->patchJson(route('shop.customer.update'), ['phone' => 'invalid'])->assertUnprocessable();
        $this->deleteJson(route('shop.customer.destroy'))->assertOk()->assertJsonPath('saved', false);
        $this->assertNull($user->fresh()->shop_customer_profile);
    }

    public function test_general_and_delivery_tabs_save_independently(): void
    {
        config(['shop.enabled' => true]);
        $user = User::factory()->create();
        $this->actingAs($user)->patchJson(route('shop.customer.update'), [
            'section' => 'general', 'first_name' => 'Ada', 'last_name' => 'Deneme', 'phone' => '05001234567',
        ])->assertOk()->assertJsonPath('profile.first_name', 'Ada');
        $this->patchJson(route('shop.customer.update'), [
            'section' => 'delivery', 'province_id' => 6, 'district_id' => 1872, 'neighborhood_id' => 1914, 'address' => 'Örnek adres',
        ])->assertOk()->assertJsonPath('profile.first_name', 'Ada')->assertJsonPath('profile.province', 'Ankara');
        $this->patchJson(route('shop.customer.update'), [
            'section' => 'general', 'first_name' => 'Yeni', 'last_name' => 'Deneme', 'phone' => '05001234567',
        ])->assertOk()->assertJsonPath('profile.province', 'Ankara');
        $this->patchJson(route('shop.customer.update'), ['section' => 'invalid'])->assertUnprocessable();
    }

    public function test_address_relationship_is_checked_on_server(): void
    {
        config(['shop.enabled' => true]);
        $this->actingAs(User::factory()->create());
        $this->getJson(route('shop.customer.addresses'))->assertOk()->assertJsonPath('provinces.0.name', 'Ankara');
        $this->getJson(route('shop.customer.addresses', ['province_id' => 6]))->assertOk()->assertJsonPath('districts.0.neighborhoods.0.id', 1914);
        $this->patchJson(route('shop.customer.update'), [
            'section' => 'delivery', 'province_id' => 6, 'district_id' => 1872,
            'neighborhood_id' => 999, 'address' => 'Örnek adres',
        ])->assertUnprocessable()->assertJsonValidationErrors('neighborhood_id');
    }
}
