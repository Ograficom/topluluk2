<?php

namespace Tests\Feature;

use App\Models\ShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopManagementTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_image_paths_are_restricted_to_shop_media(): void
    {
        $this->assertNull(ShopSetting::imageUrl('../private.png', 'products'));
        $this->assertNull(ShopSetting::imageUrl('shop/slides/banner.png', 'products'));
        $this->assertNull(ShopSetting::imageUrl('shop/products/payload.svg', 'products'));
        $this->assertNotNull(ShopSetting::imageUrl('shop/products/product.webp', 'products'));
    }
}
