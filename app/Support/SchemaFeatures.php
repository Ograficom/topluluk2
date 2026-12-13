<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Yeni sütunlara dayanan özellikler, sunucuda migration henüz çalışmadıysa sessizce kapalı kalır
 * (sayfa hata vermez). Sonuç istek içinde ve 10 dakika önbellekte tutulur.
 */
final class SchemaFeatures
{
    private static array $memo = [];

    public static function has(string $table, string $column): bool
    {
        $key = $table.'.'.$column;
        if (array_key_exists($key, self::$memo)) return self::$memo[$key];

        try {
            $cacheKey = 'schema-feature:'.$key;
            $value = app()->runningUnitTests()
                ? Schema::hasColumn($table, $column)
                : (bool) Cache::remember($cacheKey, now()->addMinutes(10), fn () => Schema::hasColumn($table, $column) ? 1 : 0);
        } catch (\Throwable) {
            $value = false;
        }

        return self::$memo[$key] = $value;
    }

    public static function flush(): void
    {
        self::$memo = [];
    }
}
