<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ShopSetting extends Model
{
    protected $fillable = ['products', 'slides'];

    protected function casts(): array
    {
        return ['products' => 'array', 'slides' => 'array', 'public_enabled' => 'boolean', 'legal' => 'array'];
    }

    public static function defaults(): array
    {
        $products = [];
        foreach (config('shop.products', []) as $slug => $product) {
            $products[] = ['slug' => $slug, 'enabled' => true, 'image' => null, 'price' => null] + $product;
        }

        return [
            'products' => $products,
            'slides' => [
                ['caption' => 'OgraFi Shop', 'title' => 'Yeni bir keşif alanı.', 'description' => 'Mağaza koleksiyonlarımız hazırlanıyor.', 'icon' => 'shopping-bag', 'image' => null, 'enabled' => true],
                ['caption' => 'Teknoloji', 'title' => 'Günlük hayatınıza eşlik eden ürünler.', 'description' => 'Yeni koleksiyonlar için mağazamızı takip edin.', 'icon' => 'headphones', 'image' => null, 'enabled' => true],
                ['caption' => 'Koleksiyonlar', 'title' => 'Kendiniz ve sevdikleriniz için.', 'description' => 'Farklı kategorilerde ürünler yakında.', 'icon' => 'gift', 'image' => null, 'enabled' => true],
            ],
        ];
    }

    public static function settings(): array
    {
        if (! Schema::hasTable('shop_settings')) {
            return static::defaults();
        }

        $record = static::query()->find(1);

        return $record ? $record->only(['products', 'slides']) : static::defaults();
    }

    public static function isPublicEnabled(): bool
    {
        if (! Schema::hasColumn('shop_settings', 'public_enabled')) {
            return (bool) config('shop.enabled');
        }

        $enabled = static::query()->whereKey(1)->value('public_enabled');

        return $enabled === null ? (bool) config('shop.enabled') : (bool) $enabled;
    }

    public static function setPublicEnabled(bool $enabled): void
    {
        $defaults = static::defaults();
        $now = now();

        // Only change visibility on existing records; never replace their catalog.
        DB::table('shop_settings')->upsert([[
            'id' => 1,
            'products' => json_encode($defaults['products'], JSON_THROW_ON_ERROR),
            'slides' => json_encode($defaults['slides'], JSON_THROW_ON_ERROR),
            'public_enabled' => $enabled,
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['id'], ['public_enabled', 'updated_at']);
    }

    public static function productsForDisplay(): array
    {
        return collect(static::settings()['products'])
            ->filter(fn (array $product): bool => (bool) ($product['enabled'] ?? false))
            ->map(function (array $product): array {
                $product['images'] = static::productImagePaths($product);
                $product['image'] = $product['images'][0] ?? null;

                return $product;
            })
            ->keyBy('slug')->all();
    }

    public static function featuredProductsForDisplay(): array
    {
        if (! static::isPublicEnabled()) {
            return [];
        }

        return array_filter(static::productsForDisplay(), fn (array $product): bool => (bool) ($product['featured'] ?? false));
    }

    public static function slidesForDisplay(): array
    {
        return collect(static::settings()['slides'])
            ->filter(fn (array $slide): bool => (bool) ($slide['enabled'] ?? false))
            ->values()->all();
    }

    public const MAX_PRODUCT_IMAGES = 10;

    /**
     * Preserve legacy single-image products until their gallery is explicitly saved.
     * The first image is also used by existing Shop cards and featured-product feeds.
     */
    public static function productImagePaths(array $product): array
    {
        $paths = array_key_exists('images', $product)
            ? (is_array($product['images']) ? $product['images'] : [])
            : [$product['image'] ?? null];

        return collect($paths)
            ->filter(fn ($path): bool => is_string($path) && static::imageUrl($path, 'products') !== null)
            ->unique()->take(static::MAX_PRODUCT_IMAGES)->values()->all();
    }

    public static function imageUrl(?string $path, string $directory): ?string
    {
        if (! $path || ! preg_match('~^shop/'.preg_quote($directory, '~').'/[a-zA-Z0-9._-]+\.(?:jpe?g|png|webp|gif)$~iD', $path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}
