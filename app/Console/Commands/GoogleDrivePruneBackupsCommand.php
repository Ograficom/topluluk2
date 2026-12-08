<?php

namespace App\Console\Commands;

use App\Models\GoogleDriveConnection;
use App\Services\GoogleDrive\GoogleDriveStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class GoogleDrivePruneBackupsCommand extends Command
{
    protected $signature = 'google-drive:prune {--execute : Actually delete expired backups}';
    protected $description = 'Delete encrypted Google Drive backups older than the configured retention period';

    public function handle(GoogleDriveStorage $storage): int
    {
        if (! config('google-drive.enabled') || ! config('google-drive.backup_enabled')) {
            $this->warn('Google Drive yedeklemesi etkin değil.');
            return self::SUCCESS;
        }

        $connection = GoogleDriveConnection::current();
        if (! $connection?->isConnected() || ! $connection->root_folder_id) {
            $this->error('Google Drive bağlantısı veya kök klasörü bulunamadı.');
            return self::FAILURE;
        }

        $retention = max(1, (int) config('google-drive.backup_retention', 30));
        $cutoff = now()->subDays($retention);
        $deleted = 0;
        $execute = $this->option('execute');
        if ($execute && ! config('google-drive.prune_enabled')) {
            $this->error('Eski yedeklerin silinmesi etkin değil.');
            return self::FAILURE;
        }

        try {
            $backups = collect($storage->listFiles($connection->root_folder_id, 'ografi-db-'))
                ->filter(fn ($file) => preg_match('/^ografi-db-\d{4}-\d{2}-\d{2}_\d{6}(?:-[a-f0-9]{12})?\.sql\.enc$/D', $file['name']) && ! empty($file['created_time']))
                ->sortByDesc(fn ($file) => Carbon::parse($file['created_time'])->getTimestamp())->values();
            // Preserve the newest backup even when it is older than the retention period.
            foreach ($backups->slice(1) as $file) {

                if (Carbon::parse($file['created_time'])->lt($cutoff)) {
                    if ($execute) {
                        $storage->delete($file['id']);
                    }
                    $deleted++;
                }
            }

            $this->info(($execute ? "Silinen" : "Silinebilir (önizleme)") . " eski yedek: {$deleted}. Saklama süresi: {$retention} gün.");
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            $connection->forceFill(['last_error' => mb_substr($exception->getMessage(), 0, 2000)])->save();
            return self::FAILURE;
        }
    }
}
