<?php

declare(strict_types=1);

namespace App\Ship\Storage\Models;

use App\Ship\Storage\Contracts\TenantStorageInterface;
use App\Ship\Storage\Exceptions\DocumentTamperedException;
use App\Ship\Storage\Exceptions\ImmutableDocumentException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ArchivedDocument extends Model
{
    use HasFactory;

    protected $table = 'archived_documents';

    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'document_type',
        'document_number',
        'storage_driver',
        'storage_path',
        'file_size_bytes',
        'mime_type',
        'sha256_hash',
        'metadata',
        'is_locked',
        'created_by',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_locked' => 'boolean',
        'file_size_bytes' => 'integer',
        'created_by' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (ArchivedDocument $document): void {
            if ($document->is_locked) {
                $forbiddenChanges = ['storage_path', 'sha256_hash', 'file_size_bytes', 'metadata', 'document_number'];
                foreach ($forbiddenChanges as $attribute) {
                    if ($document->isDirty($attribute)) {
                        throw new ImmutableDocumentException(
                            "Financial document '{$document->document_number}' is locked and attribute '{$attribute}' cannot be modified."
                        );
                    }
                }
            }
        });

        static::deleting(function (ArchivedDocument $document): void {
            if ($document->is_locked) {
                throw new ImmutableDocumentException(
                    "Financial document '{$document->document_number}' is legally locked and cannot be deleted."
                );
            }
        });
    }

    /**
     * Polymorphic relation to parent entity (e.g. SalesOrder, SalesReturn, Invoice).
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Verify whether the physical file in storage matches the cryptographic SHA-256 hash.
     */
    public function verifyIntegrity(TenantStorageInterface $storage): bool
    {
        if (! $storage->exists($this->storage_path)) {
            return false;
        }

        $stream = $storage->readStream($this->storage_path);
        if ($stream === null || ! is_resource($stream)) {
            return false;
        }

        $ctx = hash_init('sha256');
        hash_update_stream($ctx, $stream);
        $calculatedHash = hash_final($ctx);

        if (is_resource($stream)) {
            fclose($stream);
        }

        return hash_equals($this->sha256_hash, $calculatedHash);
    }

    /**
     * Validate integrity and throw an exception if tampering or corruption is detected.
     *
     * @throws DocumentTamperedException
     */
    public function assertIntegrity(TenantStorageInterface $storage): void
    {
        if (! $this->verifyIntegrity($storage)) {
            throw new DocumentTamperedException(
                "Document '{$this->document_number}' failed cryptographic integrity check! Expected SHA-256: {$this->sha256_hash}"
            );
        }
    }
}
