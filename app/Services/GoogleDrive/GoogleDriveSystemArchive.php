<?php

namespace App\Services\GoogleDrive;

use RuntimeException;
use Symfony\Component\Process\Process;

class GoogleDriveSystemArchive
{
    /**
     * Archive the project (including .env and user files) and explicitly
     * selected Nginx configuration. Never follow symlinks or include scratch
     * backups, logs, dependencies, caches, or other websites.
     */
    public function create(string $project, array $nginxPaths, string $destination): void
    {
        $project = realpath($project);
        if ($project === false || ! is_file($project.'/.env') || ! is_readable($project.'/.env')) {
            throw new RuntimeException('Proje veya .env dosyası okunamıyor.');
        }

        $name = basename($project);
        $command = [
            'tar', '-czf', $destination,
            '--exclude='.$name.'/.git',
            '--exclude='.$name.'/vendor',
            '--exclude='.$name.'/node_modules',
            '--exclude='.$name.'/storage/logs',
            '--exclude='.$name.'/storage/framework',
            '--exclude='.$name.'/bootstrap/cache',
            '--exclude='.$name.'/storage/app/private/google-drive-backups',
            '--exclude='.$name.'/storage/app/private/google-drive-restore',
            '--exclude='.$name.'/storage/app/private/google-drive-system-backups',
            '--exclude='.$name.'/storage/app/private/google-drive-system-restore',
            '--exclude='.$name.'/storage/app/google-drive-staging',
            '--exclude='.$name.'/storage/app/private/google-drive-staging',
            '-C', dirname($project), $name,
        ];

        foreach ($nginxPaths as $path) {
            if (! is_string($path) || ! str_starts_with($path, '/') || ! file_exists($path) || ! is_readable($path)) {
                throw new RuntimeException('Nginx yedekleme yolu eksik veya okunamıyor: '.(string) $path);
            }
            if (is_link($path)) {
                throw new RuntimeException('Nginx yedekleme yolu sembolik bağlantı: '.$path);
            }
            array_push($command, '-C', '/', ltrim($path, '/'));
        }

        if ($nginxPaths === []) {
            throw new RuntimeException('Nginx yapılandırma yolları tanımlanmalı.');
        }

        $process = new Process($command);
        $process->setTimeout(null);
        $process->run();
        // Exit 1 (files changed during archiving) is also a failure.
        if (! $process->isSuccessful()) {
            throw new RuntimeException('Sistem arşivi oluşturulamadı: '.mb_substr($process->getErrorOutput(), 0, 1000));
        }
        clearstatcache(true, $destination);
        if (! is_file($destination) || filesize($destination) === 0) {
            throw new RuntimeException('Sistem arşivi boş.');
        }
    }
}
