<?php

namespace Tests\Unit;

use App\Services\GoogleDrive\GoogleDriveSystemArchive;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class GoogleDriveSystemArchiveTest extends TestCase
{
    public function test_archive_includes_media_source_env_and_nginx_without_scratch_files(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            // Arşiv Linux sunucusu içindir (GNU tar, "/" ile başlayan yollar); Windows'ta sembolik bağlantı da yetki ister.
            $this->markTestSkipped('Sistem arşivi testi Linux üzerinde çalışır.');
        }

        $root = sys_get_temp_dir().'/ografi-archive-'.bin2hex(random_bytes(8));
        $project = $root.'/project';
        mkdir($project.'/storage/app/public', 0700, true);
        mkdir($project.'/storage/app/private/google-drive-system-backups', 0700, true);
        mkdir($project.'/vendor', 0700, true);
        mkdir($project.'/public/uploads', 0700, true);
        try {
            file_put_contents($project.'/.env', 'APP_KEY=test-only');
            file_put_contents($project.'/source.php', '<?php');
            file_put_contents($project.'/storage/app/public/avatar.jpg', 'image');
            file_put_contents($project.'/public/uploads/video.mp4', 'video');
            file_put_contents($project.'/storage/app/private/google-drive-system-backups/old.tar.gz', 'skip');
            file_put_contents($project.'/vendor/package.php', 'skip');
            file_put_contents($root.'/nginx.conf', 'server {}');
            file_put_contents($root.'/outside.txt', 'outside');
            symlink($root.'/outside.txt', $project.'/outside-link');
            $destination = $root.'/backup.tar.gz';

            app(GoogleDriveSystemArchive::class)->create($project, [$root.'/nginx.conf'], $destination);
            $process = new Process(['tar', '-tzf', $destination]);
            $process->mustRun();
            $listing = $process->getOutput();

            foreach (['project/.env', 'project/source.php', 'project/storage/app/public/avatar.jpg', 'project/public/uploads/video.mp4', 'nginx.conf', 'project/outside-link'] as $entry) {
                $this->assertStringContainsString($entry, $listing);
            }
            foreach (['old.tar.gz', 'project/vendor', 'outside.txt'] as $excluded) {
                $this->assertStringNotContainsString($excluded, $listing);
            }
        } finally {
            File::deleteDirectory($root);
        }
    }

    public function test_missing_nginx_config_does_not_produce_partial_archive(): void
    {
        $root = sys_get_temp_dir().'/ografi-archive-'.bin2hex(random_bytes(8));
        mkdir($root.'/project', 0700, true);
        file_put_contents($root.'/project/.env', 'APP_KEY=test-only');
        try {
            $this->expectException(\RuntimeException::class);
            app(GoogleDriveSystemArchive::class)->create($root.'/project', [$root.'/missing.conf'], $root.'/backup.tar.gz');
        } finally {
            $this->assertFileDoesNotExist($root.'/backup.tar.gz');
            File::deleteDirectory($root);
        }
    }
}
