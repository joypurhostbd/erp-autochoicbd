<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Storage\Services\StorageMigrationService;
use App\Ship\Storage\Services\TenantStorageManager;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantStorageLocalScopingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('r2');
        Storage::fake('s3');
    }

    public function test_local_adapter_resolves_to_tenant_isolated_directory(): void
    {
        $tenant = new Tenant;
        $tenant->id = 'test-scoping-tenant';
        $tenant->storage_driver = 'local';

        $manager = $this->app->make(TenantStorageManager::class);
        $migrationService = new StorageMigrationService($manager);

        $localAdapter = $migrationService->resolveLocalAdapter($tenant);

        // 1. Put file via tenant local adapter
        $filePath = 'catalog/item1.pdf';
        $content = 'pdf-invoice-content';
        $localAdapter->put($filePath, $content);

        // 2. Adapter should see it
        $this->assertTrue($localAdapter->exists($filePath));
        $this->assertEquals($content, $localAdapter->get($filePath));

        // 3. Global public disk should NOT have it in its root
        $this->assertFalse(Storage::disk('public')->exists($filePath));

        // 4. Physical isolated tenant directory should contain the file
        $physicalPath = storage_path("tenant{$tenant->id}/app/public/{$filePath}");
        $this->assertFileExists($physicalPath);

        // Cleanup
        $localAdapter->delete($filePath);
        $this->assertFileDoesNotExist($physicalPath);
    }

    public function test_two_tenants_have_isolated_local_namespaces(): void
    {
        $tenantA = new Tenant;
        $tenantA->id = 'store-alpha';
        $tenantA->storage_driver = 'local';

        $tenantB = new Tenant;
        $tenantB->id = 'store-beta';
        $tenantB->storage_driver = 'local';

        $manager = $this->app->make(TenantStorageManager::class);
        $migrationService = new StorageMigrationService($manager);

        $adapterA = $migrationService->resolveLocalAdapter($tenantA);
        $adapterB = $migrationService->resolveLocalAdapter($tenantB);

        $adapterA->put('document.txt', 'Store Alpha Confidential');
        $adapterB->put('document.txt', 'Store Beta Public');

        $this->assertEquals('Store Alpha Confidential', $adapterA->get('document.txt'));
        $this->assertEquals('Store Beta Public', $adapterB->get('document.txt'));

        // Cleanup
        $adapterA->delete('document.txt');
        $adapterB->delete('document.txt');
    }

    public function test_tenant_storage_destination_binding_and_driver_resolution(): void
    {
        $tenant = new Tenant;
        $tenant->id = 'store-gamma';
        $tenant->storage_driver = 'r2';
        $tenant->storage_destination_id = 999;

        $destination = new BackupDestination;
        $destination->id = 999;
        $destination->name = 'Cloudflare R2 Primary';
        $destination->driver = 'r2';
        $destination->root_path = 'company-bucket';
        $destination->is_active = true;

        $tenant->setRelation('storageDestination', $destination);

        $resolvedDest = $tenant->getActiveStorageDestination();
        $this->assertNotNull($resolvedDest);
        $this->assertEquals(999, $resolvedDest->id);
        $this->assertEquals('r2', $resolvedDest->driver);
        $this->assertEquals('company-bucket', $resolvedDest->root_path);
    }

    public function test_cloud_storage_resolution_uses_standardized_app_public_root(): void
    {
        $tenant = new Tenant;
        $tenant->id = 'store-cloud-tenant';
        $tenant->storage_driver = 'r2';
        $tenant->storage_destination_id = 888;

        $destination = new BackupDestination;
        $destination->id = 888;
        $destination->name = 'Cloudflare R2 Bucket';
        $destination->driver = 'r2';
        $destination->root_path = 'my-cloud-bucket';
        $destination->is_active = true;
        $destination->host = 'https://accountid.r2.cloudflarestorage.com';

        $tenant->setRelation('storageDestination', $destination);

        $manager = $this->app->make(TenantStorageManager::class);
        $migrationService = new StorageMigrationService($manager);

        $adapter = $migrationService->resolveAdapterForDestination($tenant, $destination);
        $this->assertEquals('r2', $adapter->getProviderName());

        $diskConfig = config('filesystems.disks.tenant_dest_888');
        $this->assertNotNull($diskConfig);
        $this->assertEquals('tenants/store-cloud-tenant/app/public', $diskConfig['root']);
    }
}
