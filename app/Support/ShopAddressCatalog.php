<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class ShopAddressCatalog
{
    public static function path(): string
    {
        return config('shop.address_catalog_path', storage_path('app/private/shop-addresses.json'));
    }

    public static function read(): array
    {
        $path = self::path();
        abort_unless(is_readable($path), 503, 'Adres listesi henüz yüklenmedi.');
        $data = json_decode(file_get_contents($path), true);
        abort_unless(is_array($data) && !empty($data['provinces']), 503, 'Adres listesi kullanılamıyor.');
        return $data['provinces'];
    }

    public static function options(?int $province = null): array
    {
        $all = self::read();
        if ($province === null) {
            return ['provinces' => array_values(array_map(static fn ($p) => ['id' => $p['id'], 'name' => $p['name']], $all))];
        }
        abort_unless(isset($all[$province]), 404);
        return ['districts' => array_values(array_map(static fn ($d) => [
            'id' => $d['id'], 'name' => $d['name'], 'neighborhoods' => array_values($d['neighborhoods']),
        ], $all[$province]['districts']))];
    }

    public static function resolve(int $province, int $district, int $neighborhood): array
    {
        $all = self::read();
        $p = $all[$province] ?? null;
        $d = $p['districts'][$district] ?? null;
        $n = $d['neighborhoods'][$neighborhood] ?? null;
        if (!$p || !$d || !$n) {
            throw ValidationException::withMessages(['neighborhood_id' => 'İl, ilçe ve mahalle seçimi birbiriyle uyumlu değil.']);
        }
        return ['province_id' => $province, 'district_id' => $district, 'neighborhood_id' => $neighborhood,
            'province' => $p['name'], 'district' => $d['name'], 'neighborhood' => $n['name']];
    }
}
