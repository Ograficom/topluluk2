<?php

namespace App\Console\Commands;

use App\Services\GoogleDrive\GoogleDriveBackupCryptor;
use Illuminate\Console\Command;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class GoogleDriveSystemDecryptCommand extends Command
{
    protected $signature = 'google-drive:system-decrypt {source : Local encrypted system backup}';
    protected $description = 'Decrypt a system backup to a new private directory without restoring live files';

    public function handle(GoogleDriveBackupCryptor $cryptor): int
    {
        $source = realpath((string) $this->argument('source'));
        if ($source === false || ! is_file($source) || ! is_readable($source)) {
            $this->error('Şifreli yedek dosyası okunamıyor.');
            return self::FAILURE;
        }

        $previousUmask = umask(0077);
        $directory = null;
        $destination = null;
        $success = false;

        try {
            $root = storage_path('app/private/google-drive-system-restore');
            if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
                throw new RuntimeException('Geri yükleme klasörü oluşturulamadı.');
            }
            if (is_link($root) || ! chmod($root, 0700)) {
                throw new RuntimeException('Geri yükleme klasörü güvenli değil.');
            }
            $directory = $root.'/'.bin2hex(random_bytes(12));
            if (! mkdir($directory, 0700)) {
                throw new RuntimeException('Özel test klasörü oluşturulamadı.');
            }

            $destination = $directory.'/system.tar.gz';
            $cryptor->decryptFile($source, $destination);
            // Verify archive readability, but never extract to the live project.
            $process = new Process(['tar', '-tzf', $destination]);
            $process->setTimeout(null);
            $process->disableOutput();
            $process->run();
            if (! $process->isSuccessful()) {
                throw new RuntimeException('Sistem arşivi geçersiz.');
            }
            $success = true;
            $this->info('Doğrulanmış açık arşiv: '.$destination);
            $this->warn('Hassas veri içerir; yalnızca izole test ortamında inceleyin ve işlem sonunda silin.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        } finally {
            if (! $success) {
                if ($destination && is_file($destination)) @unlink($destination);
                if ($directory && is_dir($directory)) @rmdir($directory);
            }
            umask($previousUmask);
        }
    }
}
