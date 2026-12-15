<?php

namespace App\Support;

/**
 * Liste/kart kopyası görsel adresi.
 *
 * Bir yazının görseli başka sayfalarda (Benzer yazılar, sağ sütun, akış kartları) da gösterilince Google Görseller
 * o görseli yazının kendi sayfası yerine en güçlü/en yeni gösterildiği sayfaya bağlıyordu (ör. bütün görseller
 * "Ografi Shop: Yeni Bir Keşif Alanı!" başlığıyla listeleniyordu). Kartlardaki kopyalar ?k=liste ekiyle verilir;
 * public/.htaccess bu adresleri "noindex, noimageindex" ile döner. Böylece görsel yalnızca yazı sayfasındaki
 * eksiz adresiyle (ve site haritasıyla) indekslenir.
 */
class ListeGorseli
{
    public static function url(?string $url): ?string
    {
        if (! is_string($url) || $url === '') return $url;

        // Yalnızca kendi /storage dosyalarımız; dış adreslerin (imzalı URL vb.) sorgusuna dokunulmaz.
        $path = parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($path) || ! str_starts_with($path, '/storage/')) return $url;
        if ($host !== null && $host !== parse_url(url('/'), PHP_URL_HOST)) return $url;
        if (preg_match('/[?&]k=liste(&|$)/', $url)) return $url;

        return $url.(str_contains($url, '?') ? '&' : '?').'k=liste';
    }
}
