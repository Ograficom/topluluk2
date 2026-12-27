<?php

namespace App\Console\Commands;

use App\Services\ReelImporter;
use Illuminate\Console\Command;

class FetchReels extends Command
{
    protected $signature = 'reels:fetch';
    protected $description = 'Etkin sosyal medya kanallarından yeni reels çeker.';

    public function handle(ReelImporter $importer): int
    {
        $result = $importer->fetchAll();
        $this->info("Kanal: {$result['sources']} · Yeni reels: {$result['items']} · Hata: {$result['errors']}");

        return $result['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
