<?php

declare(strict_types=1);

namespace App\Ship\Storage\Services;

use App\Ship\Storage\Exceptions\DocumentTamperedException;
use App\Ship\Storage\Models\ArchivedDocument;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentSnapshotService
{
    public function __construct(
        protected TenantStorageManager $storageManager
    ) {}

    /**
     * Archive an immutable financial document snapshot.
     *
     * @param  Model  $documentable  Parent model (e.g. SalesOrder, SalesReturn)
     * @param  string  $documentType  Type identifier (e.g. invoice, receipt, credit_note)
     * @param  string  $documentNumber  Human-readable reference number (e.g. SO-2026-0001)
     * @param  string  $binaryContent  Binary content (e.g. generated PDF)
     * @param  array  $metadata  Key-value snapshot of financial data (totals, taxes, client info)
     * @param  int|null  $createdBy  User ID who generated or authorized this snapshot
     *
     * @throws DocumentTamperedException
     */
    public function archive(
        Model $documentable,
        string $documentType,
        string $documentNumber,
        string $binaryContent,
        array $metadata = [],
        ?int $createdBy = null
    ): ArchivedDocument {
        $adapter = $this->storageManager->adapter();

        // 1. Calculate cryptographic SHA-256
        $sha256 = hash('sha256', $binaryContent);
        $fileSize = strlen($binaryContent);

        // 2. Build deterministic path: archived_documents/{YYYY}/{MM}/{doc_type}_{doc_num}_{hash12}.pdf
        $now = Carbon::now();
        $cleanNumber = preg_replace('/[^A-Za-z0-9_\-]/', '_', $documentNumber);
        $shortHash = substr($sha256, 0, 12);
        $storagePath = sprintf(
            'archived_documents/%s/%s/%s_%s_%s.pdf',
            $now->format('Y'),
            $now->format('m'),
            Str::slug($documentType),
            $cleanNumber,
            $shortHash
        );

        // 3. Write to storage
        $written = $adapter->put($storagePath, $binaryContent, [
            'mimetype' => 'application/pdf',
            'visibility' => 'private',
        ]);

        if (! $written) {
            throw new \RuntimeException("Failed to write archived document to storage: {$storagePath}");
        }

        // 4. Persist database record
        /** @var ArchivedDocument $archivedDoc */
        $archivedDoc = ArchivedDocument::create([
            'documentable_type' => $documentable->getMorphClass(),
            'documentable_id' => $documentable->getKey(),
            'document_type' => $documentType,
            'document_number' => $documentNumber,
            'storage_driver' => $adapter->getProviderName(),
            'storage_path' => $storagePath,
            'file_size_bytes' => $fileSize,
            'mime_type' => 'application/pdf',
            'sha256_hash' => $sha256,
            'metadata' => $metadata,
            'is_locked' => true,
            'created_by' => $createdBy,
        ]);

        // 5. Immediate cryptographic verification
        $archivedDoc->assertIntegrity($adapter);

        Log::info("Archived immutable document created: {$documentType} {$documentNumber} ({$storagePath}) SHA: {$sha256}");

        return $archivedDoc;
    }

    /**
     * Cryptographically verify an existing document.
     */
    public function verify(ArchivedDocument $document): bool
    {
        return $document->verifyIntegrity($this->storageManager->adapter());
    }

    /**
     * Assert integrity of an existing document.
     *
     * @throws DocumentTamperedException
     */
    public function assertIntegrity(ArchivedDocument $document): void
    {
        $document->assertIntegrity($this->storageManager->adapter());
    }

    /**
     * Run an integrity audit sweep across all archived documents in the current tenant database.
     */
    public function auditTenantDocuments(?string $documentType = null): array
    {
        $adapter = $this->storageManager->adapter();
        $query = ArchivedDocument::query();

        if ($documentType) {
            $query->where('document_type', $documentType);
        }

        $total = 0;
        $passed = 0;
        $failed = [];

        foreach ($query->cursor() as $document) {
            $total++;
            if ($document->verifyIntegrity($adapter)) {
                $passed++;
            } else {
                $failed[] = [
                    'id' => $document->id,
                    'document_number' => $document->document_number,
                    'storage_path' => $document->storage_path,
                    'expected_sha256' => $document->sha256_hash,
                ];
            }
        }

        return [
            'total_checked' => $total,
            'passed' => $passed,
            'failed_count' => count($failed),
            'failed_items' => $failed,
            'is_clean' => count($failed) === 0,
        ];
    }

    /**
     * Stream an archived document with verified integrity.
     */
    public function streamDocument(ArchivedDocument $document, ?string $downloadName = null): StreamedResponse
    {
        $adapter = $this->storageManager->adapter();
        $document->assertIntegrity($adapter);

        $name = $downloadName ?: basename($document->storage_path);

        return $adapter->stream($document->storage_path, $name);
    }
}
