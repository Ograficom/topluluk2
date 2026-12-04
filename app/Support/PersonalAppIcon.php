<?php
namespace App\Support;

use Illuminate\Http\Request;

final class PersonalAppIcon
{
    public const OPTIONS = [
        'classic' => ['Klasik', '#FFFFFF', '#0062F5'],
        'night' => ['Gece', '#171719', '#FFFFFF'],
        'ocean' => ['Okyanus', '#0062F5', '#FFFFFF'],
        'gold' => ['Altın', '#FFF0C9', '#A67C22'],
        'pastel' => ['Pastel', '#E5DCFF', '#8763D4'],
        'ice' => ['Buz', '#DDF4FF', '#2198D5'],
    ];

    public static function selected(Request $request): string
    {
        $key = $request->cookie('ografi_app_icon', 'classic');
        return $request->user()?->isPro() && is_string($key) && isset(self::OPTIONS[$key]) ? $key : 'classic';
    }

    public static function icons(string $key): array
    {
        return array_map(fn ($size) => [
            'src' => route('pwa.personal-icon', ['variant'=>$key,'size'=>$size], false),
            'sizes' => $size.'x'.$size,
            'type' => 'image/png',
            'purpose' => 'any',
        ], [192,512]);
    }
}
