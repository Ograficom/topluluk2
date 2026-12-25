<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * 2026 yıl özeti sayfasının (/2026-yil-ozeti) içeriği. Kayıtlar site_settings.new_year_settings sütununda durur.
 */
final class YearReview
{
    public static function defaults(): array
    {
        return [
            'review_enabled' => true,
            'review_title' => '2026’da yaptıklarımız',
            'review_intro' => 'Ografi için bir gelişim yılı. Bu yıl topluluğumuz için daha kullanışlı bir deneyim oluşturmak, mobil görünümü geliştirmek ve yeni özellikler eklemek üzerine çalıştık.',
            'review_stats' => [],
            'review_milestones' => [
                ['date' => '2026-11-30', 'period' => '', 'title' => 'Mobil gezinme deneyimi', 'description' => 'Mobil alt menü ve arama butonu yeniden düzenlendi.'],
                ['date' => '2026-11-25', 'period' => '', 'title' => 'Yeni yıl modu', 'description' => 'Kar yağışı, yılbaşı ışıkları ve yeni yıla geri sayım gibi mevsimsel özellikler eklendi.'],
            ],
            'review_closing' => 'Yeni yılda da Ografi’yi birlikte geliştirmeye devam edeceğiz. Bizimle olduğunuz için teşekkürler!',
        ];
    }

    public static function settings(?SiteSetting $site): array
    {
        $raw = $site?->getAttributes()['new_year_settings'] ?? null;
        $saved = is_string($raw) ? json_decode($raw, true) : $raw;

        $defaults = self::defaults();
        $settings = array_replace($defaults, is_array($saved) ? array_intersect_key($saved, $defaults) : []);

        // Backfill dates only for the original, unchanged example milestones.
        foreach ($settings['review_milestones'] ?? [] as $index => $milestone) {
            if (array_key_exists('date', $milestone) || filled($milestone['period'] ?? null)) {
                continue;
            }

            foreach ($defaults['review_milestones'] as $default) {
                if (($milestone['title'] ?? null) === $default['title']
                    && ($milestone['description'] ?? null) === $default['description']) {
                    $settings['review_milestones'][$index]['date'] = $default['date'];
                    break;
                }
            }
        }

        return $settings;
    }
}
