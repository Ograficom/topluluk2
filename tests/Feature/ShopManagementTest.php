<?php

namespace Tests\Feature;

use App\Models\ShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.enabled' => true]);
    }

    public function test_paused_shop_is_not_accessible_but_catalog_and_pro_remain(): void
    {
        config(['shop.enabled' => false]);
        $this->get(route('shop'))->assertNotFound();
        $this->get(route('shop.checkout'))->assertNotFound();
        $this->get(route('shop.product', ['slug' => 'kablosuz-kulaklik']))->assertNotFound();
        $this->assertSame([], ShopSetting::featuredProductsForDisplay());
        $this->assertArrayHasKey('kablosuz-kulaklik', ShopSetting::productsForDisplay());
        $this->get(route('pro.index'))->assertOk();
    }

    public function test_shop_preserves_preview_catalog_until_first_save(): void
    {
        $this->assertArrayHasKey('kablosuz-kulaklik', ShopSetting::productsForDisplay());
        $this->assertCount(3, ShopSetting::slidesForDisplay());
    }

    public function test_saved_catalog_and_slides_preserve_order_and_hide_disabled_items(): void
    {
        $settings = ShopSetting::defaults();
        $settings['products'][0]['enabled'] = false;
        $settings['products'][1]['price'] = 99.90;
        $settings['slides'][0]['enabled'] = false;
        $record = new ShopSetting($settings);
        $record->id = 1;
        $record->save();

        $products = ShopSetting::productsForDisplay();
        $this->assertArrayNotHasKey('kablosuz-kulaklik', $products);
        $this->assertSame('gunluk-giyim', array_key_first($products));
        $this->assertEquals(99.90, $products['gunluk-giyim']['price']);
        $this->assertCount(2, ShopSetting::slidesForDisplay());
        $this->assertSame('Teknoloji', ShopSetting::slidesForDisplay()[0]['caption']);

        $record->update(['products' => [], 'slides' => []]);
        $this->assertSame([], ShopSetting::productsForDisplay());
        $this->assertSame([], ShopSetting::slidesForDisplay());
    }

    public function test_product_gallery_preserves_legacy_cover_and_respects_new_order(): void
    {
        $legacy = 'shop/products/legacy.png';
        $first = 'shop/products/first.webp';
        $second = 'shop/products/second.jpg';

        $this->assertSame([$legacy], ShopSetting::productImagePaths(['image' => $legacy]));
        $this->assertSame([], ShopSetting::productImagePaths(['image' => $legacy, 'images' => []]));
        $this->assertSame([$first, $second], ShopSetting::productImagePaths([
            'image' => $legacy,
            'images' => [$first, '../private.png', $second, $first],
        ]));

        $settings = ShopSetting::defaults();
        $settings['products'][0]['image'] = $legacy;
        $settings['products'][0]['images'] = [$second, $first];
        $record = new ShopSetting($settings);
        $record->id = 1;
        $record->save();

        $product = ShopSetting::productsForDisplay()['kablosuz-kulaklik'];
        $this->assertSame($second, $product['image']);
        $this->assertSame([$second, $first], $product['images']);

        $this->get(route('shop.product', ['slug' => 'kablosuz-kulaklik']))
            ->assertOk()
            ->assertSee('data-fancybox="shop-product-kablosuz-kulaklik"', false)
            ->assertSee('shop/products/second.jpg')
            ->assertSee('shop/products/first.webp');
    }

    public function test_image_paths_are_restricted_to_shop_media(): void
    {
        $this->assertNull(ShopSetting::imageUrl('../private.png', 'products'));
        $this->assertNull(ShopSetting::imageUrl('shop/slides/banner.png', 'products'));
        $this->assertNull(ShopSetting::imageUrl('shop/products/payload.svg', 'products'));
        $this->assertNotNull(ShopSetting::imageUrl('shop/products/product.webp', 'products'));
    }

    public function test_checkout_shows_catalog_prices_without_accepting_payment(): void
    {
        $settings = ShopSetting::defaults();
        $settings['products'][0]['enabled'] = false;
        $settings['products'][1]['price'] = 1500;
        $record = new ShopSetting($settings);
        $record->id = 1;
        $record->save();

        $this->get(route('shop'))
            ->assertOk()->assertSee(route('shop.checkout'));

        $this->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('data-checkout-row="gunluk-giyim"', false)
            ->assertSee('data-price-cents="150000"', false)
            ->assertDontSee('data-checkout-row="kablosuz-kulaklik"', false)
            ->assertSee('Ödeme henüz aktif değil');
    }


    public function test_removed_payment_route_is_unavailable(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('pro.checkout.test'));
        $this->actingAs(\App\Models\User::factory()->create())
            ->get('/pro/odeme/test?plan=monthly')->assertNotFound();
    }

    public function test_pro_payment_form_rejects_unsupported_payment_method(): void
    {
        $user = \App\Models\User::factory()->create();
        $this->actingAs($user)->post(route('settings.pro.subscribe'), [
            'plan' => 'yearly',
            'method' => 'google_pay_test',
        ])->assertSessionHasErrors('method');
        $this->assertDatabaseCount('pro_subscriptions', 0);
    }

    public function test_pro_bank_transfer_still_creates_pending_subscription(): void
    {
        config(['redesign.pro.prices.monthly' => 75]);
        $user = \App\Models\User::factory()->create();
        $this->actingAs($user)->post(route('settings.pro.subscribe'), [
            'plan' => 'monthly',
            'method' => 'havale',
        ])->assertRedirect(route('settings.section', 'pro'));
        $this->assertDatabaseHas('pro_subscriptions', [
            'user_id' => $user->id,
            'plan' => 'monthly',
            'method' => 'havale',
            'status' => \App\Models\ProSubscription::STATUS_PENDING,
        ]);
        $this->assertFalse($user->refresh()->isPro());
    }

    public function test_saved_visibility_overrides_config_and_keeps_catalog_unchanged(): void
    {
        config(['shop.enabled' => false]);
        ShopSetting::setPublicEnabled(true);
        $record = ShopSetting::query()->findOrFail(1);
        $products = $record->products;
        $products[0]['name'] = 'Test ürünü';
        $record->update(['products' => $products]);

        $this->assertTrue(ShopSetting::isPublicEnabled());
        $this->get(route('shop'))->assertOk();

        ShopSetting::setPublicEnabled(false);
        $this->assertFalse(ShopSetting::isPublicEnabled());
        $this->get(route('shop'))->assertNotFound();
        $this->assertSame($products, $record->fresh()->products);
    }

}
