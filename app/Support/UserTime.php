<?php

namespace App\Support;

use App\Models\User;

/**
 * Kullanıcının tarih gösterimi ve zamanlanmış yayında kullanılan saat dilimi.
 * Hesaplar varsayılan olarak "UTC" ile açıldığı için seçilmemiş/UTC değer sitenin
 * görüntüleme dilimine (Türkiye saati) düşer.
 */
final class UserTime
{
    public static function zone(?User $user): string
    {
        $zone = trim((string) $user?->timezone);
        if ($zone === '' || strtoupper($zone) === 'UTC') {
            return (string) config('app.display_timezone', 'Europe/Istanbul');
        }

        return in_array($zone, timezone_identifiers_list(), true) ? $zone : (string) config('app.display_timezone', 'Europe/Istanbul');
    }
}
