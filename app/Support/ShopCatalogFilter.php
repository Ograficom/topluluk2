<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class ShopCatalogFilter
{
    public static function normalize(array $query): array
    {
        $result = [];
        foreach (['min_price', 'max_price'] as $key) {
            $value = $query[$key] ?? null;
            if (is_numeric($value) && is_finite((float) $value) && (float) $value >= 0 && (float) $value <= 99999999) {
                $result[$key] = round((float) $value, 2);
            }
        }
        if (isset($result['min_price'], $result['max_price']) && $result['min_price'] > $result['max_price']) {
            [$result['min_price'], $result['max_price']] = [$result['max_price'], $result['min_price']];
        }
        if (($query['discount'] ?? null) === '1' || ($query['discount'] ?? null) === 1) $result['discount'] = '1';
        if (in_array($query['stock'] ?? null, ['in', 'out', 'unknown'], true)) $result['stock'] = $query['stock'];
        if (in_array($query['sort'] ?? null, ['price_asc', 'price_desc', 'discount_desc', 'name'], true)) $result['sort'] = $query['sort'];
        if (is_string($query['q'] ?? null) && trim($query['q']) !== '') $result['q'] = mb_substr(trim($query['q']), 0, 80);
        return $result;
    }

    /** Türkçe büyük-küçük harf ve şapkalı harflerden bağımsız arama için. */
    public static function fold(string $text): string
    {
        $text = mb_strtolower(strtr($text, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');

        return strtr($text, ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
    }

    public static function discount(array $product): int
    {
        $price = $product['price'] ?? null;
        $old = $product['old_price'] ?? null;
        if (!is_numeric($price) || !is_numeric($old) || (float) $price < 0 || (float) $old <= (float) $price) return 0;
        return max(1, (int) round(100 * ((float) $old - (float) $price) / (float) $old));
    }

    public static function apply(array $products, string $category, array $filters): Collection
    {
        $items = collect($products)->filter(static function (array $item) use ($category, $filters): bool {
            if ($category !== '' && ($item['category'] ?? '') !== $category) return false;
            if (isset($filters['q']) && ! str_contains(self::fold(($item['name'] ?? '').' '.($item['short_description'] ?? '')), self::fold($filters['q']))) return false;
            $price = is_numeric($item['price'] ?? null) ? (float) $item['price'] : null;
            if (isset($filters['min_price']) && ($price === null || $price < $filters['min_price'])) return false;
            if (isset($filters['max_price']) && ($price === null || $price > $filters['max_price'])) return false;
            if (isset($filters['discount']) && self::discount($item) === 0) return false;
            $stock = is_numeric($item['stock'] ?? null) && (float) $item['stock'] >= 0 ? (int) $item['stock'] : null;
            return match ($filters['stock'] ?? '') {
                'in' => $stock !== null && $stock > 0,
                'out' => $stock === 0,
                'unknown' => $stock === null,
                default => true,
            };
        });

        return match ($filters['sort'] ?? '') {
            'price_asc' => $items->sortBy(static fn ($item) => is_numeric($item['price'] ?? null) ? (float) $item['price'] : INF),
            'price_desc' => $items->sortByDesc(static fn ($item) => is_numeric($item['price'] ?? null) ? (float) $item['price'] : -INF),
            'discount_desc' => $items->sortByDesc(static fn ($item) => self::discount($item)),
            'name' => $items->sortBy(static fn ($item) => mb_strtolower((string) ($item['name'] ?? ''))),
            default => $items,
        };
    }
}
