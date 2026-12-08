<?php

namespace App\Console\Commands;

use App\Models\GoogleDriveConnection;
use App\Services\GoogleDrive\GoogleDriveBackupCryptor;
use App\Services\GoogleDrive\GoogleDriveStorage;
use App\Services\GoogleDrive\GoogleDriveSystemArchive;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class GoogleDriveSystemBackupCommand extends Command
{
    protected $signature = 'google-drive:system-backup';
    protected $description = 'Encrypt and back up OgraFi source, media, environment and Nginx settings';

    public function handle(GoogleDriveSystemArchive $archive, GoogleDriveBackupCryptor $cryptor, GoogleDriveStorage $storage): int
    {
        if (! config('google-drive.enabled') || ! config('google-drive.system_backup_enabled')) {
            $this->error('Google Drive sistem yedeklemesi kapalı.');
            return self::FAILURE;
        }

        if (! GoogleDriveConnection::current()?->isConnected()) {
            $this->error('Google Drive hesabı bağlı değil.');
            return self::FAILURE;
        }

        // Same mutex for manual and scheduled invocations.
        $lock = Cache::lock('google-drive-system-backup', 86400);
        if (! $lock->get()) {
            $this->warn('Başka bir sistem yedeklemesi çalışıyor.');
            return self::FAILURE;
        }

        $previousUmask = umask(0077);
        $directory = null;
        $plain = null;
        $encrypted = null;
        $input = null;
        $output = null;

        try {
            $root = storage_path('app/private/google-drive-system-backups');
            if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
                throw new RuntimeException('Geçici yedek klasörü oluşturulamadı.');
            }
            if (is_link($root) || ! chmod($root, 0700)) {
                throw new RuntimeException('Geçici yedek klasörü güvenli değil.');
            }
            $stamp = now()->timezone('Europe/Istanbul')->format('Y-m-d_His').'-'.bin2hex(random_bytes(6));
            $directory = $root.'/'.$stamp;
            if (! mkdir($directory, 0700)) {
                throw new RuntimeException('Geçici arşiv klasörü oluşturulamadı.');
            }

            $plain = $directory.'/system.tar.gz';
            $encrypted = $directory.'/ografi-system-'.$stamp.'.tar.gz.enc';
            $archive->create(base_path(), config('google-drive.nginx_paths', []), $plain);
            $input = fopen($plain, 'rb');
            $output = fopen($encrypted, 'xb');
            if (! is_resource($input) || ! is_resource($output)) {
                throw new RuntimeException('Şifreleme dosyaları açılamadı.');
            }
            $cryptor->encryptStream($input, $output);
            if (! fflush($output)) {
                throw new RuntimeException('Şifreli arşiv diske yazılamadı.');
            }
            fclose($input);
            $input = null;
            fclose($output);
            $output = null;
            if (! unlink($plain)) {
                throw new RuntimeException('Geçici açık arşiv temizlenemedi.');
            }
            $plain = null;

            $uploaded = $storage->upload($encrypted, basename($encrypted));
            if (empty($uploaded['id'])) {
                throw new RuntimeException('Drive dosya kimliği alınamadı.');
            }
            $this->info('Şifreli sistem yedeği Google Drive’a yüklendi: '.basename($encrypted));
            $this->line('Drive file ID: '.$uploaded['id']);
            logger()->info('Google Drive system backup completed.', ['file_id' => $uploaded['id']]);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            logger()->error('Google Drive system backup failed.', ['type' => get_class($exception)]);
            return self::FAILURE;
        } finally {
            foreach ([$input, $output] as $handle) {
                if (is_resource($handle)) {
                    fclose($handle);
                }
            }
            foreach ([$plain, $encrypted] as $file) {
                if ($file && is_file($file)) {
                    if (! @unlink($file)) {
                        logger()->error('Google Drive system backup temporary file cleanup failed.');
                    }
                }
            }
            if ($directory && is_dir($directory)) {
                @rmdir($directory);
            }
            umask($previousUmask);
            $lock->release();
        }
    }
}
