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
    /** Kart kopyalarının servis edildiği yol. robots.txt'de kapalıdır ve X-Robots-Tag: noindex, noimageindex döner. */
    public const PREFIX = '/liste-gorsel/';

    public static function url(?string $url): ?string
    {
        if (! is_string($url) || $url === '') return $url;

        // Yalnızca kendi /storage dosyalarımız; dış adreslerin (imzalı URL vb.) sorgusuna dokunulmaz.
        $path = parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($path)) return $url;
        if ($host !== null && $host !== parse_url(url('/'), PHP_URL_HOST)) return $url;
        if (! str_starts_with($path, '/storage/')) return $url;

        // Görsel doğrudan /storage'dan gelir (sunucunun statik dosya kuralı .jpg/.webp isteklerini
        // Laravel'e iletmediği için /liste-gorsel/ yolu resimleri kırıyordu). Kopya yalnızca ?k=liste ile işaretlenir.
        if (preg_match('/[?&]k=liste(&|$)/', $url)) return $url;

        return $url.(str_contains($url, '?') ? '&' : '?').'k=liste';
    }
}
