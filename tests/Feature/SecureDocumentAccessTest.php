<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Ship\Storage\Http\Controllers\SecureDocumentAccessController;
use App\Ship\Storage\Models\ArchivedDocument;
use App\Ship\Storage\Services\DocumentAccessService;
use App\Ship\Storage\Services\TenantStorageManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DummySalesOrderEntity extends Model
{
    protected $table = 'dummy_sales_orders';

    protected $guarded = [];
}

class SecureDocumentAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Config::set('filesystems.tenant_disk', 'public');

        Schema::create('dummy_sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number');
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

        Route::get('/secure-documents/{document}', SecureDocumentAccessController::class)
            ->name('tenant.storage.secure-document');
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('archived_documents');
        Schema::dropIfExists('dummy_sales_orders');
        parent::tearDown();
    }

    public function test_signed_url_allows_secure_access_and_streams_file(): void
    {
        $manager = $this->app->make(TenantStorageManager::class);
        $accessService = new DocumentAccessService($manager);

        $order = DummySalesOrderEntity::create(['order_number' => 'SO-SECURE-001']);
        $content = '%PDF-1.4 Verified invoice content';
        $path = 'archived_documents/2026/09/invoice_SO-SECURE-001_123456.pdf';

        Storage::disk('public')->put($path, $content);

        $doc = ArchivedDocument::create([
            'documentable_type' => $order->getMorphClass(),
            'documentable_id' => $order->id,
            'document_type' => 'invoice',
            'document_number' => 'SO-SECURE-001',
            'storage_driver' => 'local',
            'storage_path' => $path,
            'file_size_bytes' => strlen($content),
            'mime_type' => 'application/pdf',
            'sha256_hash' => hash('sha256', $content),
            'metadata' => ['customer_id' => 42],
            'is_locked' => true,
        ]);

        // Generate signed URL
        $signedUrl = $accessService->getSignedUrl($doc, ttlMinutes: 10);
        $this->assertStringContainsString('signature=', $signedUrl);

        // Access via signed URL
        $response = $this->get($signedUrl);
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Document-Integrity-SHA256', $doc->sha256_hash);
    }

    public function test_unauthenticated_access_without_signature_is_forbidden(): void
    {
        $order = DummySalesOrderEntity::create(['order_number' => 'SO-FORBIDDEN-001']);
        $path = 'archived_documents/2026/09/invoice_SO-FORBIDDEN-001.pdf';
        Storage::disk('public')->put($path, 'dummy content');

        $doc = ArchivedDocument::create([
            'documentable_type' => $order->getMorphClass(),
            'documentable_id' => $order->id,
            'document_type' => 'invoice',
            'document_number' => 'SO-FORBIDDEN-001',
            'storage_driver' => 'local',
            'storage_path' => $path,
            'file_size_bytes' => 13,
            'mime_type' => 'application/pdf',
            'sha256_hash' => hash('sha256', 'dummy content'),
            'metadata' => [],
            'is_locked' => true,
        ]);

        // Direct request without signed signature parameter
        $response = $this->get("/secure-documents/{$doc->id}");
        $response->assertStatus(403);
    }

    public function test_tampered_document_via_signed_url_fails_with_server_error(): void
    {
        $manager = $this->app->make(TenantStorageManager::class);
        $accessService = new DocumentAccessService($manager);

        $order = DummySalesOrderEntity::create(['order_number' => 'SO-TAMPER-URL']);
        $content = '%PDF-1.4 Original Content';
        $path = 'archived_documents/2026/09/invoice_SO-TAMPER-URL.pdf';

        Storage::disk('public')->put($path, $content);

        $doc = ArchivedDocument::create([
            'documentable_type' => $order->getMorphClass(),
            'documentable_id' => $order->id,
            'document_type' => 'invoice',
            'document_number' => 'SO-TAMPER-URL',
            'storage_driver' => 'local',
            'storage_path' => $path,
            'file_size_bytes' => strlen($content),
            'mime_type' => 'application/pdf',
            'sha256_hash' => hash('sha256', $content),
            'metadata' => [],
            'is_locked' => true,
        ]);

        $signedUrl = $accessService->getSignedUrl($doc, ttlMinutes: 10);

        // Now tamper with the stored file content
        Storage::disk('public')->put($path, '%PDF-1.4 Tampered Malicious Data');

        // Access via signed URL should trigger cryptographic integrity failure (500)
        $response = $this->get($signedUrl);
        $response->assertStatus(500);
    }
}
