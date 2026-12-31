<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Ship\Storage\Exceptions\DocumentTamperedException;
use App\Ship\Storage\Exceptions\ImmutableDocumentException;
use App\Ship\Storage\Models\ArchivedDocument;
use App\Ship\Storage\Services\DocumentSnapshotService;
use App\Ship\Storage\Services\TenantStorageManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DummyInvoiceEntity extends Model
{
    protected $table = 'dummy_invoices';

    protected $guarded = [];
}

class ArchivedDocumentIntegrityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Config::set('filesystems.tenant_disk', 'public');

        Schema::create('dummy_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('order_number');
            $table->decimal('total_amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('archived_documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->string('document_type', 50)->index();
            $table->string('document_number', 100)->index();
            $table->string('storage_driver', 50)->default('local');
            $table->string('storage_path');
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('mime_type', 100)->default('application/pdf');
            $table->string('sha256_hash', 64)->index();
            $table->json('metadata')->nullable();
            $table->boolean('is_locked')->default(true)->index();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
            $table->index(['document_type', 'document_number']);
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('archived_documents');
        Schema::dropIfExists('dummy_invoices');
        parent::tearDown();
    }

    public function test_archive_document_creates_immutable_record_with_sha256(): void
    {
        $invoice = DummyInvoiceEntity::create([
            'order_number' => 'INV-2026-999',
            'total_amount' => 5000.00,
        ]);

        $manager = $this->app->make(TenantStorageManager::class);
        $snapshotService = new DocumentSnapshotService($manager);

        $fakePdfContent = '%PDF-1.4 Fake immutable invoice binary content with unique seed '.uniqid();
        $expectedHash = hash('sha256', $fakePdfContent);

        $archived = $snapshotService->archive(
            documentable: $invoice,
            documentType: 'invoice',
            documentNumber: 'INV-2026-999',
            binaryContent: $fakePdfContent,
            metadata: ['total' => 5000.00, 'currency' => 'BDT'],
            createdBy: 1
        );

        $this->assertInstanceOf(ArchivedDocument::class, $archived);
        $this->assertEquals('invoice', $archived->document_type);
        $this->assertEquals('INV-2026-999', $archived->document_number);
        $this->assertEquals($expectedHash, $archived->sha256_hash);
        $this->assertEquals(strlen($fakePdfContent), $archived->file_size_bytes);
        $this->assertTrue($archived->is_locked);
        $this->assertTrue($manager->exists($archived->storage_path));
        $this->assertTrue($archived->verifyIntegrity($manager->adapter()));
    }

    public function test_archived_document_cannot_be_modified_when_locked(): void
    {
        $invoice = DummyInvoiceEntity::create([
            'order_number' => 'INV-LOCK-01',
            'total_amount' => 1000.00,
        ]);

        $manager = $this->app->make(TenantStorageManager::class);
        $snapshotService = new DocumentSnapshotService($manager);

        $archived = $snapshotService->archive(
            documentable: $invoice,
            documentType: 'invoice',
            documentNumber: 'INV-LOCK-01',
            binaryContent: '%PDF-1.4 locked content',
            metadata: ['test' => true]
        );

        $this->expectException(ImmutableDocumentException::class);
        $archived->update([
            'sha256_hash' => 'tampered_hash_value_1234567890abcdef',
        ]);
    }

    public function test_archived_document_cannot_be_deleted_when_locked(): void
    {
        $invoice = DummyInvoiceEntity::create([
            'order_number' => 'INV-LOCK-02',
            'total_amount' => 2000.00,
        ]);

        $manager = $this->app->make(TenantStorageManager::class);
        $snapshotService = new DocumentSnapshotService($manager);

        $archived = $snapshotService->archive(
            documentable: $invoice,
            documentType: 'invoice',
            documentNumber: 'INV-LOCK-02',
            binaryContent: '%PDF-1.4 locked content 2',
            metadata: ['test' => true]
        );

        $this->expectException(ImmutableDocumentException::class);
        $archived->delete();
    }

    public function test_storage_adapter_prevents_direct_file_deletion_and_overwrite(): void
    {
        $invoice = DummyInvoiceEntity::create([
            'order_number' => 'INV-ADAPTER-01',
            'total_amount' => 3000.00,
        ]);

        $manager = $this->app->make(TenantStorageManager::class);
        $snapshotService = new DocumentSnapshotService($manager);

        $archived = $snapshotService->archive(
            documentable: $invoice,
            documentType: 'invoice',
            documentNumber: 'INV-ADAPTER-01',
            binaryContent: '%PDF-1.4 protected adapter content',
            metadata: ['test' => true]
        );

        $adapter = $manager->adapter();

        // 1. Trying to delete file directly on adapter throws ImmutableDocumentException
        $deleted = false;
        try {
            $adapter->delete($archived->storage_path);
        } catch (ImmutableDocumentException $e) {
            $deleted = true;
        }
        $this->assertTrue($deleted, 'Direct file deletion should throw ImmutableDocumentException');

        // 2. Trying to overwrite file directly on adapter throws ImmutableDocumentException
        $overwritten = false;
        try {
            $adapter->put($archived->storage_path, 'tampered-data-stream');
        } catch (ImmutableDocumentException $e) {
            $overwritten = true;
        }
        $this->assertTrue($overwritten, 'Direct file overwrite should throw ImmutableDocumentException');
    }

    public function test_tampered_file_detection_fails_integrity_check(): void
    {
        $invoice = DummyInvoiceEntity::create([
            'order_number' => 'INV-TAMPER-01',
            'total_amount' => 4000.00,
        ]);

        $manager = $this->app->make(TenantStorageManager::class);
        $snapshotService = new DocumentSnapshotService($manager);

        $archived = $snapshotService->archive(
            documentable: $invoice,
            documentType: 'invoice',
            documentNumber: 'INV-TAMPER-01',
            binaryContent: '%PDF-1.4 genuine content before tamper',
            metadata: ['test' => true]
        );

        $adapter = $manager->adapter();

        // Tamper directly by bypassing adapter enforcement
        $adapter->withoutImmutability(function ($adp) use ($archived) {
            Storage::disk('public')->put($archived->storage_path, '%PDF-1.4 malicious hacker payload');
        });

        // Verify that cryptographic check catches the tampering
        $this->assertFalse($archived->verifyIntegrity($adapter));

        $this->expectException(DocumentTamperedException::class);
        $archived->assertIntegrity($adapter);
    }

    public function test_audit_tenant_documents_detects_clean_and_tampered_files(): void
    {
        $manager = $this->app->make(TenantStorageManager::class);
        $snapshotService = new DocumentSnapshotService($manager);

        $inv1 = DummyInvoiceEntity::create(['order_number' => 'AUDIT-1', 'total_amount' => 100]);
        $inv2 = DummyInvoiceEntity::create(['order_number' => 'AUDIT-2', 'total_amount' => 200]);

        $doc1 = $snapshotService->archive($inv1, 'invoice', 'AUDIT-1', 'content-1');
        $doc2 = $snapshotService->archive($inv2, 'invoice', 'AUDIT-2', 'content-2');

        // Audit before tampering
        $report1 = $snapshotService->auditTenantDocuments('invoice');
        $this->assertTrue($report1['is_clean']);
        $this->assertEquals(2, $report1['total_checked']);
        $this->assertEquals(2, $report1['passed']);
        $this->assertEquals(0, $report1['failed_count']);

        // Tamper doc2
        $manager->adapter()->withoutImmutability(function () use ($doc2) {
            Storage::disk('public')->put($doc2->storage_path, 'corrupted');
        });

        // Audit after tampering
        $report2 = $snapshotService->auditTenantDocuments('invoice');
        $this->assertFalse($report2['is_clean']);
        $this->assertEquals(2, $report2['total_checked']);
        $this->assertEquals(1, $report2['passed']);
        $this->assertEquals(1, $report2['failed_count']);
        $this->assertEquals('AUDIT-2', $report2['failed_items'][0]['document_number']);
    }
}
