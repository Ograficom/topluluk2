<?php

namespace Tests\Unit;

use App\Support\ShopCatalogFilter;
use PHPUnit\Framework\TestCase;

class ShopCatalogFilterTest extends TestCase
{
    public function test_combined_filters_use_catalog_data_and_preserve_slugs(): void
    {
        $products = [
            'a' => ['category' => 'giyim', 'price' => 80, 'old_price' => 100, 'stock' => 3],
            'b' => ['category' => 'giyim', 'price' => 120, 'stock' => 0],
            'c' => ['category' => 'giyim'],
            'd' => ['category' => 'teknoloji', 'price' => 50, 'old_price' => 100, 'stock' => 1],
        ];
        $f = ShopCatalogFilter::normalize(['min_price' => '50', 'max_price' => '100', 'stock' => 'in', 'discount' => '1']);
        $this->assertSame(['a'], ShopCatalogFilter::apply($products, 'giyim', $f)->keys()->all());
        $this->assertSame(['b'], ShopCatalogFilter::apply($products, '', ['stock' => 'out'])->keys()->all());
        $this->assertSame(['c'], ShopCatalogFilter::apply($products, '', ['stock' => 'unknown'])->keys()->all());
        $this->assertSame(['b', 'a', 'd', 'c'], ShopCatalogFilter::apply($products, '', ['sort' => 'price_desc'])->keys()->all());
        $this->assertSame(20, ShopCatalogFilter::discount($products['a']));
        $this->assertSame([], ShopCatalogFilter::normalize(['min_price' => ['x'], 'stock' => 'bad', 'sort' => 'bad']));
    }
}
