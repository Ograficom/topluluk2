<?php
namespace App\Support;
use App\Models\SiteSetting;
class SidebarWidgets
{
    public const LABELS = [
        'advertisement' => 'Reklam alanı',
        'comments' => 'Son yorumlar',
        'posts' => 'Popüler yazılar',
        'authors' => 'Popüler yazarlar',
        'tags' => 'Etiketler',
    ];
    public static function states(?SiteSetting $settings): array
    {
        $stored = json_decode((string) ($settings?->getRawOriginal('sidebar_widgets') ?? ''), true);
        $defaults = array_fill_keys(array_keys(self::LABELS), true);
        return array_replace($defaults, array_intersect_key(is_array($stored) ? $stored : [], $defaults));
    }
}
