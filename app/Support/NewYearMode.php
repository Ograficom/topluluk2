<?php

namespace App\Support;

use App\Models\SiteSetting;
use Carbon\CarbonImmutable;

final class NewYearMode
{
    public const ZONE = 'Europe/Istanbul';

    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'snow' => true,
            'lights' => true,
            'logo' => true,
            'countdown' => true,
            'confetti' => true,
            'corner_scene' => true,
            'review_enabled' => true,
            'review_button' => '2026’da neler yaptık?',
            'review_title' => '2026’da yaptıklarımız',
            'review_intro' => 'Ografi için bir gelişim yılı. Bu yıl topluluğumuz için daha kullanışlı bir deneyim oluşturmak, mobil görünümü geliştirmek ve yeni özellikler eklemek üzerine çalıştık.',
            'review_stats' => [],
            'review_milestones' => [
                ['date' => '2026-11-30', 'period' => '', 'title' => 'Mobil gezinme deneyimi', 'description' => 'Mobil alt menü ve arama butonu yeniden düzenlendi.'],
                ['date' => '2026-11-25', 'period' => '', 'title' => 'Yeni yıl modu', 'description' => 'Kar yağışı, yılbaşı ışıkları ve yeni yıla geri sayım gibi mevsimsel özellikler eklendi.'],
            ],
            'review_closing' => 'Yeni yılda da Ografi’yi birlikte geliştirmeye devam edeceğiz. Bizimle olduğunuz için teşekkürler!',
            'start_date' => '2026-12-01',
            'end_date' => '2027-01-05',
            'target_year' => 2027,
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

    public static function active(array $settings): bool
    {
        // Yeni yıl modu kapatıldı (kar, ışıklar, logo şapkası, geri sayım, köşe sahnesi, yıl özeti bağlantısı).
        // Yeniden açmak için bu satırı silmek yeterli; ayarlar admin panelinde duruyor.
        return false;

        if (! $settings['enabled']) {
            return false;
        }

        $now = CarbonImmutable::now(self::ZONE);

        return $now->gte(CarbonImmutable::parse($settings['start_date'], self::ZONE)->startOfDay())
            && $now->lte(CarbonImmutable::parse($settings['end_date'], self::ZONE)->endOfDay());
    }

    public static function target(array $settings): CarbonImmutable
    {
        return CarbonImmutable::create((int) $settings['target_year'], 1, 1, 0, 0, 0, self::ZONE);
    }
}
