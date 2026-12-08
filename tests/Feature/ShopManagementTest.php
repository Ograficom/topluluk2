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

    public function test_paused_shop_is_not_accessible_but_catalog_and_pro_checkout_remain(): void
    {
        config(['shop.enabled' => false, 'redesign.pro.prices.monthly' => 75]);
        $this->get(route('shop'))->assertNotFound();
        $this->get(route('shop.checkout'))->assertNotFound();
        $this->get(route('shop.product', ['slug' => 'kablosuz-kulaklik']))->assertNotFound();
        $this->assertSame([], ShopSetting::featuredProductsForDisplay());
        $this->assertArrayHasKey('kablosuz-kulaklik', ShopSetting::productsForDisplay());
        $this->actingAs(\App\Models\User::factory()->create())->get(route('pro.checkout.test', ['plan' => 'monthly']))->assertOk();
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

    public function test_checkout_gives_the_cart_script_only_shown_products_and_asks_guests_to_log_in(): void
    {
        $settings = ShopSetting::defaults();
        $settings['products'][0]['enabled'] = false;
        $settings['products'][1]['price'] = 1500;
        $record = new ShopSetting($settings);
        $record->id = 1;
        $record->save();

        $this->get(route('shop'))
            ->assertOk()->assertSee(route('shop.checkout'));

        // Siparişler açıldı (2026-12-08): ödeme sayfası sepeti tarayıcıdaki betikle kurar, fiyat ve stoku sunucu denetler.
        $this->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('id="shop-urunler"', false)
            ->assertSee('"gunluk-giyim":{', false)
            ->assertSee('"fiyat":1500', false)
            ->assertDontSee('"kablosuz-kulaklik":{', false)
            ->assertSee('Sipariş için giriş yap');
    }


    public function test_shop_checkout_has_no_google_pay_test(): void
    {
        $this->get(route('shop.checkout', ['google-pay' => 'test']))
            ->assertOk()
            ->assertDontSee('data-google-pay', false)
            ->assertDontSee('pay.google.com', false);
    }

    public function test_pro_payment_form_redirects_google_pay_without_creating_subscription(): void
    {
        $user = \App\Models\User::factory()->create();
        $this->actingAs($user)->post(route('settings.pro.subscribe'), [
            'plan' => 'yearly',
            'method' => 'google_pay_test',
        ])->assertRedirect(route('pro.checkout.test', ['plan' => 'yearly']));
        $this->assertDatabaseCount('pro_subscriptions', 0);
    }

    public function test_pro_google_pay_checkout_uses_configured_plan_and_never_grants_membership(): void
    {
        config(['redesign.pro.prices.monthly' => 49, 'redesign.pro.prices.yearly' => 490]);
        $url = route('pro.checkout.test', ['plan' => 'yearly']);
        $this->get($url)->assertRedirect(route('login'));
        $user = \App\Models\User::factory()->create();
        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('data-pro-checkout="1"', false)
            ->assertSee('data-price-cents="49000"', false)
            ->assertSee('Gerçek ödeme yapılmadı ve PRO üyeliği etkinleştirilmedi.')
            ->assertDontSee('data-checkout-remove=', false);
        $this->get(route('pro.checkout.test', ['plan' => 'invalid']))->assertNotFound();
        $this->assertFalse($user->refresh()->isPro());
        $this->assertDatabaseCount('pro_subscriptions', 0);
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
