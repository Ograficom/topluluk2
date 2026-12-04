<?php

namespace App\Console\Commands;

use App\Services\CollectibleService;
use Illuminate\Console\Command;

/**
 * Koleksiyon rozetlerini dağıtır: biten ayın yazar ve yorumcu rozetleri, yıl rozetleri ve dün girenlerin serileri.
 * Her gece çalışır (routes/console.php). Geçmiş bir ay için: php artisan koleksiyon:dagit --ay=2026-10
 */
class DistributeCollectibles extends Command
{
    protected $signature = 'koleksiyon:dagit {--ay= : YYYY-AA biçiminde ay; boşsa geçen ay}';

    protected $description = 'Koleksiyon rozetlerini dağıtır (ayın yazarları ve yorumcuları, seriler, yıllar)';

    public function handle(CollectibleService $collectibles): int
    {
        $month = $this->option('ay');
        if ($month !== null && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month)) {
            $this->error('Ay YYYY-AA biçiminde olmalı, örneğin 2026-11.');

            return self::INVALID;
        }

        $result = $collectibles->distribute($month);
        $this->info($result['month'].' sıralamasından '.$result['monthly'].' rozet, yıllar ve serilerden '.$result['other'].' rozet verildi.');

        return self::SUCCESS;
    }
}
