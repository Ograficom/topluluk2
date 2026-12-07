<?php

namespace App\Console\Commands;

use App\Support\ShopAddressCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ImportShopAddresses extends Command
{
    protected $signature = 'shop:import-addresses {--source= : Optional local upstream checkout directory}';
    protected $description = 'Import the pinned Turkish province, district and neighborhood dataset';
    private const REVISION = '316dbeedf32cae72006114ec1ec5a24a5d546ef1';
    private const BASE = 'https://raw.githubusercontent.com/melihozkara/il-ilce-mahalle-sokak-veritabani/';

    private function rows(string $path): array
    {
        $source = $this->option('source');
        $body = $source ? File::get(rtrim($source, '/').'/data/'.$path)
            : Http::connectTimeout(10)->timeout(45)->retry(3, 700)->get(self::BASE.self::REVISION.'/data/'.$path)->throw()->body();
        return array_map(static fn ($line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR), preg_split('/\R/u', trim($body), -1, PREG_SPLIT_NO_EMPTY));
    }

    private function name(array $row, string $field = 'adi'): string
    {
        $name = trim((string) ($row[$field] ?? ''));
        if ($name === '') throw new RuntimeException('Empty address name');
        // Turkish I/İ casing.
        return preg_replace_callback('/(^|[\s.\/(])(\p{L})/u', static fn ($m) => $m[1].mb_strtoupper(strtr($m[2], ['i' => 'İ', 'ı' => 'I']), 'UTF-8'),
            mb_strtolower(strtr($name, ['I' => 'ı', 'İ' => 'i']), 'UTF-8'));
    }

    public function handle(): int
    {
        try {
            $all = []; $districtCount = 0; $neighborhoodCount = 0;
            foreach ($this->rows('iller.jsonl') as $p) {
                $pid = (int) $p['kimlikNo'];
                if ($pid < 1 || $pid > 81 || isset($all[$pid])) throw new RuntimeException('Invalid province ID');
                $districts = [];
                foreach ($this->rows("il-$pid/ilceler.jsonl") as $d) {
                    $did = (int) $d['kimlikNo'];
                    if ((int) $d['il_id'] !== $pid || $did <= 0 || isset($districts[$did])) throw new RuntimeException('Invalid district relationship');
                    $districts[$did] = ['id' => $did, 'name' => $this->name($d), 'neighborhoods' => []];
                    $districtCount++;
                }
                foreach ($this->rows("il-$pid/mahalleler.jsonl") as $n) {
                    $did = (int) $n['ilce_id']; $nid = (int) $n['kimlikNo'];
                    if ((int) $n['il_id'] !== $pid || $nid <= 0 || !isset($districts[$did]) || isset($districts[$did]['neighborhoods'][$nid])) throw new RuntimeException('Invalid neighborhood relationship');
                    $districts[$did]['neighborhoods'][$nid] = ['id' => $nid, 'name' => $this->name($n, 'bilesenAdi')];
                    $neighborhoodCount++;
                }
                $all[$pid] = ['id' => $pid, 'name' => $this->name($p), 'districts' => $districts];
                $this->line(count($all).'/81 '.$all[$pid]['name']);
            }
            if (count($all) !== 81 || $districtCount !== 973 || $neighborhoodCount !== 73398) {
                throw new RuntimeException("Unexpected dataset counts: ".count($all)."/$districtCount/$neighborhoodCount");
            }
            $path = ShopAddressCatalog::path();
            File::ensureDirectoryExists(dirname($path));
            File::replace($path, json_encode(['revision' => self::REVISION, 'provinces' => $all], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $this->info("Imported 81 provinces, $districtCount districts, $neighborhoodCount neighborhoods.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Import failed; previous address catalog preserved: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
