<?php

namespace App\Support;

use App\Models\User;

/**
 * PRO profil fotoğrafı çerçevesi (2026-12-14): iki renkli degrade halka + parıltı (topluluk.css [data-r6-cerceve]).
 * Kayıt (users.avatar_frame): null = varsayılan (buz), hazır ad (altin, gul...), "tema", "kapali" ya da "#RRGGBB#RRGGBB".
 */
final class AvatarFrame
{
    public const DEFAULT = 'buz';

    /** ad => [görünen ad, başlangıç rengi, bitiş rengi] */
    public const PRESETS = [
        'buz' => ['Buz', '#8FDBFF', '#1E6BFF'],
        'altin' => ['Altın', '#FFE38A', '#C27C0E'],
        'gul' => ['Gül', '#FFB8CC', '#E0336F'],
        'zumrut' => ['Zümrüt', '#9BF5C9', '#0F8F63'],
        'ametist' => ['Ametist', '#DCC2FF', '#7A3BE6'],
        'alev' => ['Alev', '#FFD066', '#F0302F'],
        'aurora' => ['Aurora', '#4BEBD9', '#A25CFF'],
        'gece' => ['Gece', '#9AA8FF', '#232A7A'],
    ];

    /** @return array{0:string,1:string}|null */
    public static function colours(?User $user): ?array
    {
        if (! $user || ! $user->isPro()) return null;
        $value = SchemaFeatures::has('users', 'avatar_frame') ? ($user->getAttributes()['avatar_frame'] ?? null) : null;

        return self::resolve(is_string($value) ? $value : null, $user);
    }

    /** @return array{0:string,1:string}|null */
    public static function resolve(?string $value, ?User $user = null): ?array
    {
        if ($value === 'kapali') return null;
        if ($value !== null && isset(self::PRESETS[$value])) return [self::PRESETS[$value][1], self::PRESETS[$value][2]];
        if ($value !== null && preg_match('/\A(#[0-9a-fA-F]{6})(#[0-9a-fA-F]{6})\z/', $value, $m)) return [strtoupper($m[1]), strtoupper($m[2])];
        if ($value !== null && preg_match('/\A#[0-9a-fA-F]{6}\z/', $value)) return [strtoupper($value), strtoupper($value)];
        if ($value === 'tema') {
            $accent = $user?->getAttributes()['accent'] ?? null;
            $colour = is_string($accent) && preg_match('/\A#[0-9a-fA-F]{6}\z/', $accent)
                ? strtoupper($accent)
                : (string) (config('redesign.accents.'.($accent ?: 'mavi').'.light') ?: '#0B5DD7');

            return [$colour, $colour];
        }

        return [self::PRESETS[self::DEFAULT][1], self::PRESETS[self::DEFAULT][2]];
    }

    /** CSS değişkenleri: style="..." içine eklenir. */
    public static function vars(?User $user, int $size = 40): string
    {
        $colours = self::colours($user);

        return $colours ? '--c1:'.$colours[0].';--c2:'.$colours[1].';--cs:'.$size.'px' : '';
    }

    /** Stili olmayan <img> için hazır öznitelikler. */
    public static function attr(?User $user, int $size = 40): string
    {
        $vars = self::vars($user, $size);

        return $vars === '' ? '' : ' data-r6-cerceve style="'.e($vars).'"';
    }
}
