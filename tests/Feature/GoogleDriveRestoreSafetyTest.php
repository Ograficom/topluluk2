<?php

namespace Tests\Feature;

use Tests\TestCase;

class GoogleDriveRestoreSafetyTest extends TestCase
{
    public function test_restore_rejects_production_database(): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql.database' => 'live_db', 'google-drive.enabled' => true]);
        $this->artisan('google-drive:restore', ['fileId' => 'unused', 'targetDatabase' => 'live_db', '--confirm-target' => true])->assertExitCode(1);
    }

    public function test_restore_requires_separate_credentials_before_downloading(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.driver' => 'mysql',
            'database.connections.mysql.database' => 'live_db',
            'database.connections.mysql.username' => 'live_user',
            'google-drive.enabled' => true,
            'google-drive.restore_username' => 'live_user',
            'google-drive.restore_password' => 'test-password',
        ]);
        $this->artisan('google-drive:restore', ['fileId' => 'unused', 'targetDatabase' => 'test_db', '--confirm-target' => true])->assertExitCode(1);
        config(['google-drive.restore_username' => null]);
        $this->artisan('google-drive:restore', ['fileId' => 'unused', 'targetDatabase' => 'test_db', '--confirm-target' => true])->assertExitCode(1);
    }
}
