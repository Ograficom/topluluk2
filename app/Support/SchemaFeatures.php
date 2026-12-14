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
            // Yalnız "var" sonucu önbelleğe girer; göç çalışır çalışmaz özellik açılır.
            $cacheKey = 'schema-feature:'.$key;
            if (! app()->runningUnitTests() && Cache::get($cacheKey) === 1) {
                $value = true;
            } else {
                $value = Schema::hasColumn($table, $column);
                if ($value && ! app()->runningUnitTests()) Cache::put($cacheKey, 1, now()->addDay());
            }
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
