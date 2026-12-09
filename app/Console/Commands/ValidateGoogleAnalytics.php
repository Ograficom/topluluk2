<?php

namespace App\Console\Commands;

use App\Services\GoogleAnalyticsMeasurement;
use Illuminate\Console\Command;

class ValidateGoogleAnalytics extends Command
{
    protected $signature = 'analytics:ga4-check';
    protected $description = 'Validate GA4 Measurement Protocol configuration without sending a reportable event';

    public function handle(GoogleAnalyticsMeasurement $measurement): int
    {
        if (! $measurement->configured()) {
            $this->error('GA4 kapalı veya ölçüm kimliği / gizli anahtar eksik.');
            return self::FAILURE;
        }
        if (! $measurement->validate()) {
            $this->error('GA4 doğrulama isteği başarısız. Yapılandırmayı ve ağ bağlantısını kontrol edin.');
            return self::FAILURE;
        }
        $this->info('GA4 olay biçimi doğrulandı. Raporlara test olayı eklenmedi.');
        $this->warn('Google doğrulama uç noktası gizli anahtarın doğruluğunu garanti etmez. Gerçek izinli olayı Analytics panelinden kontrol edin.');
        return self::SUCCESS;
    }
}
