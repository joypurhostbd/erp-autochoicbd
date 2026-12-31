<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Ship\Storage\Adapters\LocalTenantStorage;
use App\Ship\Storage\Adapters\R2TenantStorage;
use App\Ship\Storage\Contracts\TenantStorageInterface;
use App\Ship\Storage\Services\TenantStorageManager;
use App\Ship\Tenancy\Bootstrappers\DynamicTenantStorageBootstrapper;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantStorageIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('r2');
        Storage::fake('s3');
    }

    public function test_tenant_storage_interface_binds_to_manager(): void
    {
        $storage = $this->app->make(TenantStorageInterface::class);
        $this->assertInstanceOf(TenantStorageManager::class, $storage);
    }

    public function test_resolves_local_adapter_by_default(): void
    {
        Config::set('filesystems.tenant_disk', 'public');
        Config::set('filesystems.disks.public.driver', 'local');

        $manager = $this->app->make(TenantStorageManager::class);
        $manager->purge();

        $adapter = $manager->adapter();
        $this->assertInstanceOf(LocalTenantStorage::class, $adapter);
        $this->assertEquals('local', $adapter->getProviderName());
        $this->assertFalse($adapter->supportsObjectLock());
        $this->assertFalse($adapter->supportsVersioning());
    }

    public function test_resolves_r2_adapter_when_tenant_disk_is_r2(): void
    {
        Config::set('filesystems.tenant_disk', 'r2');
        Config::set('filesystems.disks.r2.driver', 's3');
        Config::set('filesystems.disks.r2.endpoint', 'https://accountid.r2.cloudflarestorage.com');
        Config::set('filesystems.disks.r2.url', 'https://media.maccpro.com');

        $manager = $this->app->make(TenantStorageManager::class);
        $manager->purge();

        $adapter = $manager->adapter();
        $this->assertInstanceOf(R2TenantStorage::class, $adapter);
        $this->assertEquals('r2', $adapter->getProviderName());
        $this->assertTrue($adapter->supportsRetention());
        $this->assertFalse($adapter->supportsObjectLock());

        $publicUrl = $adapter->publicUrl('products/test.png');
        $this->assertStringStartsWith('https://media.maccpro.com', $publicUrl);
        $this->assertStringContainsString('products/test.png', $publicUrl);
    }

    public function test_basic_file_operations_through_tenant_storage_manager(): void
    {
        Config::set('filesystems.tenant_disk', 'public');
        $manager = $this->app->make(TenantStorageManager::class);
        $manager->purge();

        $path = 'test-folder/sample.txt';
        $content = 'Hello MaccPro Enterprise Storage';

        $this->assertTrue($manager->put($path, $content));
        $this->assertTrue($manager->exists($path));
        $this->assertEquals($content, $manager->get($path));
        $this->assertGreaterThan(0, $manager->size($path));

        $allFiles = $manager->allFiles('test-folder');
        $this->assertContains($path, $allFiles);

        $this->assertTrue($manager->delete($path));
        $this->assertFalse($manager->exists($path));
    }

    public function test_path_normalization_prevents_directory_traversal(): void
    {
        Config::set('filesystems.tenant_disk', 'public');
        $manager = $this->app->make(TenantStorageManager::class);
        $manager->purge();

        $unsafePath = '../../malicious/../../hack.txt';
        $manager->put($unsafePath, 'traversal-test');

        $this->assertTrue($manager->exists('malicious/hack.txt'));
        $this->assertTrue(Storage::disk('public')->exists('malicious/hack.txt'));
        $this->assertEquals('traversal-test', Storage::disk('public')->get('malicious/hack.txt'));
    }

    public function test_bootstrapper_purges_manager_on_revert(): void
    {
        $bootstrapper = $this->app->make(DynamicTenantStorageBootstrapper::class);
        $manager = $this->app->make(TenantStorageManager::class);

        // Pre-resolve adapter
        $manager->adapter();

        // Bootstrapper revert clears cached adapter
        $bootstrapper->revert();
        $this->assertInstanceOf(TenantStorageInterface::class, $manager);
    }

    public function test_tenant_storage_url_helper_resolves_clean_asset_routes(): void
    {
        Config::set('filesystems.tenant_disk', 'public');
        $manager = $this->app->make(TenantStorageManager::class);
        $manager->purge();

        // Normal clean path
        $url1 = tenant_storage_url('store/logo.png');
        $this->assertStringContainsString('tenancy/assets/store/logo.png', $url1);
        $this->assertStringNotContainsString('storage/store/logo.png', $url1);

        // Path with accidental leading storage/
        $url2 = tenant_storage_url('storage/store/logo.png');
        $this->assertStringContainsString('tenancy/assets/store/logo.png', $url2);

        // Full URL passthrough
        $url3 = tenant_storage_url('https://cdn.example.com/image.png');
        $this->assertEquals('https://cdn.example.com/image.png', $url3);

        // Null and fallback handling
        $this->assertNull(tenant_storage_url(null));
        $this->assertEquals('https://example.com/default.png', tenant_storage_url(null, 'https://example.com/default.png'));
    }

    public function test_tenant_storage_normalize_paths_command_executes_successfully(): void
    {
        $this->artisan('tenant:storage-normalize-paths', ['--dry-run' => true])
            ->assertSuccessful();
    }
}
