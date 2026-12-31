<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Storage\Commands\EnforceStorageRetentionCommand;
use App\Ship\Storage\Models\DocumentRetentionPolicy;
use App\Ship\Storage\Services\FileSecurityValidator;
use App\Ship\Storage\Services\StorageMigrationService;
use App\Ship\Storage\Services\TenantStorageManager;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageSecurityAndPurgeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Config::set('filesystems.tenant_disk', 'public');
    }

    public function test_file_security_validator_detects_magic_bytes(): void
    {
        $validator = new FileSecurityValidator;

        $jpegBinary = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01";
        $this->assertEquals('image/jpeg', $validator->detectMagicMime($jpegBinary));

        $pngBinary = "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR";
        $this->assertEquals('image/png', $validator->detectMagicMime($pngBinary));

        $pdfBinary = "%PDF-1.4\n1 0 obj\n<<>>\nendobj";
        $this->assertEquals('application/pdf', $validator->detectMagicMime($pdfBinary));
    }

    public function test_file_security_validator_blocks_polyglot_and_php_injections(): void
    {
        $validator = new FileSecurityValidator;

        // 1. Polyglot image with embedded PHP
        $polyglotJpeg = "\xFF\xD8\xFF\xE0".'some image data'.'<?php phpinfo(); ?>';
        $this->assertTrue($validator->isExecutableOrScript($polyglotJpeg, 'innocent.jpg'));

        // 2. SVG with embedded script
        $maliciousSvg = "<svg xmlns='http://www.w3.org/2000/svg'><script>alert('xss')</script></svg>";
        $this->assertTrue($validator->isExecutableOrScript($maliciousSvg, 'image.svg'));

        // 3. Dangerous extension
        $this->assertTrue($validator->isExecutableOrScript('plain data', 'backdoor.phtml'));
    }

    public function test_purge_tenant_storage_deletes_all_tenant_files(): void
    {
        $tenant = new Tenant;
        $tenant->id = 'tenant-purge-test';
        $tenant->storage_driver = 'local';
        $tenant->storage_config = [];

        $manager = $this->app->make(TenantStorageManager::class);
        $migrationService = new StorageMigrationService($manager);

        $adapter = $migrationService->resolveAdapterForDriver($tenant, 'local');
        $adapter->put('products/item1.jpg', 'img1');
        $adapter->put('invoices/inv1.pdf', 'pdf1');
        $adapter->put('archived_documents/2026/09/inv_SO_01.pdf', 'archive1');

        $this->assertTrue($adapter->exists('products/item1.jpg'));
        $this->assertTrue($adapter->exists('invoices/inv1.pdf'));
        $this->assertTrue($adapter->exists('archived_documents/2026/09/inv_SO_01.pdf'));

        // Execute tenant purge
        $purgedCount = $manager->purgeTenantStorage($tenant);
        $this->assertEquals(3, $purgedCount);

        // Verify files are completely purged
        $this->assertFalse($adapter->exists('products/item1.jpg'));
        $this->assertFalse($adapter->exists('invoices/inv1.pdf'));
        $this->assertFalse($adapter->exists('archived_documents/2026/09/inv_SO_01.pdf'));
    }

    public function test_document_retention_policy_and_purge_command(): void
    {
        $policy = new DocumentRetentionPolicy([
            'document_type' => 'invoice',
            'retention_period_days' => 2555,
            'legal_hold' => true,
        ]);

        $this->assertEquals('invoice', $policy->document_type);
        $this->assertTrue($policy->legal_hold);

        $command = new EnforceStorageRetentionCommand;
        $manager = $this->app->make(TenantStorageManager::class);
        $this->assertInstanceOf(EnforceStorageRetentionCommand::class, $command);
    }
}
