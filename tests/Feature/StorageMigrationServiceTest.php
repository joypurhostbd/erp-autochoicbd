<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Storage\Services\StorageMigrationService;
use App\Ship\Storage\Services\TenantStorageManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageMigrationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('r2');
        Storage::fake('s3');

        Config::set('filesystems.tenant_disk', 'r2');
        Config::set('filesystems.disks.r2.driver', 's3');
        Config::set('filesystems.disks.r2.endpoint', 'https://accountid.r2.cloudflarestorage.com');

        File::deleteDirectory(storage_path('tenanttest-client-01'));
        File::deleteDirectory(storage_path('tenanttest-resumable-client'));

        Schema::connection('central')->create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('storage_driver')->default('local');
            $table->json('storage_config')->nullable();
            $table->timestamp('storage_migrated_at')->nullable();
            $table->unsignedBigInteger('storage_bytes_used')->default(0);
            $table->json('data')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('tenanttest-client-01'));
        File::deleteDirectory(storage_path('tenanttest-resumable-client'));
        Schema::connection('central')->dropIfExists('tenants');
        parent::tearDown();
    }

    public function test_migrates_tenant_from_local_to_remote_and_back_to_local(): void
    {
        $tenant = new Tenant;
        $tenant->id = 'test-client-01';
        $tenant->storage_driver = 'local';
        $tenant->storage_config = [];

        $manager = $this->app->make(TenantStorageManager::class);
        $migrationService = new StorageMigrationService($manager);

        // 1. Seed some files on source (local public storage)
        $localAdapter = $migrationService->resolveAdapterForDriver($tenant, 'local');
        $localAdapter->put('products/laptop.jpg', 'fake-image-bytes-data-laptop');
        $localAdapter->put('branding/logo.png', 'fake-image-bytes-data-logo');

        $this->assertTrue($localAdapter->exists('products/laptop.jpg'));
        $this->assertTrue($localAdapter->exists('branding/logo.png'));

        // 2. Execute migration to platform_remote
        $result = $migrationService->migrate($tenant, 'platform_remote');

        $this->assertTrue($result['success']);
        $this->assertEquals('completed', $result['status']);
        $this->assertEquals(2, $result['files_transferred']);
        $this->assertEquals('platform_remote', $result['target_driver']);

        // 3. Verify target has files with matching content
        $remoteAdapter = $migrationService->resolveAdapterForDriver($tenant, 'platform_remote');
        $this->assertTrue($remoteAdapter->exists('products/laptop.jpg'));
        $this->assertTrue($remoteAdapter->exists('branding/logo.png'));
        $this->assertEquals('fake-image-bytes-data-laptop', $remoteAdapter->get('products/laptop.jpg'));
        $this->assertEquals('fake-image-bytes-data-logo', $remoteAdapter->get('branding/logo.png'));

        // 4. Add another file to remote and migrate back from remote to local
        $remoteAdapter->put('invoices/INV-001.pdf', 'fake-pdf-invoice-data');

        $resultBack = $migrationService->migrate($tenant, 'local');

        $this->assertTrue($resultBack['success']);
        $this->assertEquals('completed', $resultBack['status']);
        $this->assertEquals('local', $resultBack['target_driver']);
        $this->assertTrue($localAdapter->exists('invoices/INV-001.pdf'));
        $this->assertEquals('fake-pdf-invoice-data', $localAdapter->get('invoices/INV-001.pdf'));
    }

    public function test_resumable_migration_skips_identical_files(): void
    {
        $tenant = new Tenant;
        $tenant->id = 'test-resumable-client';
        $tenant->storage_driver = 'local';
        $tenant->storage_config = [];

        $manager = $this->app->make(TenantStorageManager::class);
        $migrationService = new StorageMigrationService($manager);

        $localAdapter = $migrationService->resolveAdapterForDriver($tenant, 'local');
        $remoteAdapter = $migrationService->resolveAdapterForDriver($tenant, 'platform_remote');

        // File already exists with matching content on both
        $localAdapter->put('same.txt', 'identical-content');
        $remoteAdapter->put('same.txt', 'identical-content');

        // New file only on local
        $localAdapter->put('new.txt', 'new-content');

        $result = $migrationService->migrate($tenant, 'platform_remote');

        $this->assertTrue($result['success']);
        $this->assertEquals(1, $result['files_transferred']);
        $this->assertEquals(1, $result['files_skipped']);
    }
}
