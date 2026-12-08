<?php

namespace App\Support;

use App\Models\ShopSetting;

/** Shop sayfalarının ortak görünüm yardımcıları: ürün kartı verisi, rozetler, sepet betiği için ürün listesi. */
final class ShopView
{
    public static function money(mixed $amount): string
    {
        return ShopOrders::money((float) $amount);
    }

    public static function price(array $product): ?float
    {
        return is_numeric($product['price'] ?? null) && (float) $product['price'] > 0 ? round((float) $product['price'], 2) : null;
    }

    public static function oldPrice(array $product): ?float
    {
        $price = self::price($product);

        return $price !== null && ShopCatalogFilter::discount($product) > 0 ? round((float) $product['old_price'], 2) : null;
    }

    public static function stock(array $product): ?int
    {
        return is_numeric($product['stock'] ?? null) && (float) $product['stock'] >= 0 ? (int) $product['stock'] : null;
    }

    /** Fotoğraf kartı doldursun mu (yönetimde "Fotoğraf yerleşimi"; eski ürünlerde doldurur). */
    public static function cover(array $product): bool
    {
        return ($product['image_fit'] ?? 'cover') !== 'contain';
    }

    public static function imageUrl(array $product): ?string
    {
        return ShopSetting::imageUrl($product['image'] ?? null, 'products');
    }

    public static function categoryName(array $product): string
    {
        return config('shop.categories.'.($product['category'] ?? '').'.0', '');
    }

    /** @return list<array{0: string, 1: string, 2: ?string}> [sınıf, metin, simge] */
    public static function badges(array $product): array
    {
        $stock = self::stock($product);
        if ($stock === 0) {
            return [['tukendi', 'Tükendi', null]];
        }
        $badges = [];
        if ($discount = ShopCatalogFilter::discount($product)) {
            $badges[] = ['indirim', '%'.$discount.' indirim', null];
        }
        if ($stock !== null && $stock <= 5) {
            $badges[] = ['az', 'Son '.$stock.' ürün', null];
        }
        if ($product['featured'] ?? false) {
            $badges[] = ['one', 'Öne çıkan', 'star'];
        }

        return $badges;
    }

    /** Sepet ve favori betiğinin (shop.js) okuduğu ürün listesi: yalnız gösterim için, sipariş sunucuda denetlenir. */
    public static function productMap(array $products): array
    {
        $map = [];
        foreach ($products as $slug => $product) {
            $map[$slug] = [
                'ad' => (string) ($product['name'] ?? $slug),
                'kat' => self::categoryName($product),
                'fiyat' => self::price($product),
                'eski' => self::oldPrice($product),
                'stok' => self::stock($product),
                'gorsel' => self::imageUrl($product),
                'kaplama' => self::cover($product),
                'url' => route('shop.product', ['slug' => $slug]),
            ];
        }

        return $map;
    }

    /** "Anahtar: Değer" satırlarını özellik tablosuna ayırır; kalanı paragraf olarak döner. */
    public static function splitDescription(string $text): array
    {
        $paragraphs = [];
        $specs = [];
        foreach (preg_split('/\R/u', trim($text)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^([^:]{2,40}):\s*(.{1,200})$/u', $line, $m) && ! str_contains($m[1], '.')) {
                $specs[trim($m[1])] = trim($m[2]);

                continue;
            }
            if (in_array(mb_strtolower($line), ['ürün özellikleri', 'özellikler'], true)) {
                continue;
            }
            $paragraphs[] = $line;
        }

        return [$paragraphs, $specs];
    }
}
