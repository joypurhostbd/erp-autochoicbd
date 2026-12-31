<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Settings\UI\WEB\Controllers\BackupRestoreController;
use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Services\Backup\Drivers\S3BackupStorageDriver;
use App\Modules\SuperAdmin\Services\Backup\StorageDestinationManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuperAdminBackupConsolidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
    }

    public function test_storage_destination_manager_resolves_s3_and_r2_drivers(): void
    {
        $manager = new StorageDestinationManager;

        $s3Driver = $manager->getDriver('s3');
        $this->assertInstanceOf(S3BackupStorageDriver::class, $s3Driver);

        $r2Driver = $manager->getDriver('r2');
        $this->assertInstanceOf(S3BackupStorageDriver::class, $r2Driver);
    }

    public function test_s3_backup_storage_driver_upload_and_download(): void
    {
        Config::set('filesystems.disks.s3.key', 'test-key');
        Config::set('filesystems.disks.s3.secret', 'test-secret');
        Config::set('filesystems.disks.s3.region', 'us-east-1');

        $driver = new S3BackupStorageDriver;

        $destination = new BackupDestination;
        $destination->name = 'Test AWS S3';
        $destination->driver = 's3';
        $destination->username = 'test-key';
        $destination->password = 'test-secret';
        $destination->root_path = 'test-backups/sub';

        // Create temporary local file
        $tempLocalFile = tempnam(sys_get_temp_dir(), 'backup_test_');
        file_put_contents($tempLocalFile, 'fake-backup-archive-content-12345');

        // Test upload
        $result = $driver->upload($tempLocalFile, $destination, 'backup_archive.zip', 'daily');
        $this->assertTrue($result['success']);
        $this->assertEquals('sub/daily/backup_archive.zip', $result['remote_path']);

        // Test download
        $targetDownload = tempnam(sys_get_temp_dir(), 'backup_dl_');
        $downloaded = $driver->downloadToLocal($destination, $result['remote_path'], $targetDownload);
        $this->assertTrue($downloaded);
        $this->assertEquals('fake-backup-archive-content-12345', file_get_contents($targetDownload));

        // Test delete
        $deleted = $driver->delete($destination, $result['remote_path']);
        $this->assertTrue($deleted);

        // Cleanup
        @unlink($tempLocalFile);
        @unlink($targetDownload);
    }

    public function test_tenant_settings_restore_and_remote_config_are_decommissioned(): void
    {
        $controller = $this->app->make(BackupRestoreController::class);

        $request = Request::create('/settings/backup-restore/restore', 'POST');
        $request->setLaravelSession($this->app['session.store']);

        $responseRestore = $controller->restore($request);
        $this->assertEquals(route('settings.backup-restore'), $responseRestore->getTargetUrl());
        $this->assertStringContainsString('SuperAdmin', session('warning'));

        $responseConfig = $controller->saveRemoteConfig($request);
        $this->assertEquals(route('settings.backup-restore'), $responseConfig->getTargetUrl());
        $this->assertStringContainsString('SuperAdmin', session('warning'));
    }
}
