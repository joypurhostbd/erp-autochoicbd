<?php

declare(strict_types=1);

namespace App\Ship\Storage\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentRetentionPolicy extends Model
{
    protected $table = 'document_retention_policies';

    protected $fillable = [
        'document_type',
        'retention_period_days',
        'retention_basis',
        'legal_hold',
        'effective_from',
        'effective_until',
    ];

    protected $casts = [
        'retention_period_days' => 'integer',
        'legal_hold' => 'boolean',
        'effective_from' => 'datetime',
        'effective_until' => 'datetime',
    ];

    /**
     * Determine if a document type has an active legal hold.
     */
    public static function isUnderLegalHold(string $documentType): bool
    {
        return (bool) static::where('document_type', $documentType)
            ->where('legal_hold', true)
            ->exists();
    }
}
