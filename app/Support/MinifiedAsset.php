<?php

namespace App\Support;

/**
 * public/ altındaki elle yazılmış JS dosyaları için küçültülmüş kopyayı (.min.js) verir.
 * .min.js yoksa ya da kaynak dosyadan eskiyse kaynağın kendisi kullanılır; böylece
 * kaynak düzenlenip `npm run minify` unutulsa bile site eski kodu çalıştırmaz.
 */
final class MinifiedAsset
{
    public static function url(string $path): string
    {
        $path = ltrim($path, '/');
        $source = public_path($path);
        $minPath = preg_replace('/\.js$/', '.min.js', $path);
        $min = public_path($minPath);

        $sourceTime = @filemtime($source) ?: 0;
        $minTime = $minPath !== $path ? (@filemtime($min) ?: 0) : 0;

        if ($minTime > 0 && $minTime >= $sourceTime) {
            return asset($minPath).'?v='.$minTime;
        }

        return asset($path).($sourceTime ? '?v='.$sourceTime : '');
    }
}
