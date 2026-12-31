<?php

declare(strict_types=1);

namespace App\Ship\Storage\Traits;

use App\Ship\Storage\Models\ArchivedDocument;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasArchivedDocuments
{
    /**
     * Get all archived documents associated with this entity.
     */
    public function archivedDocuments(): MorphMany
    {
        return $this->morphMany(ArchivedDocument::class, 'documentable');
    }

    /**
     * Get the latest archived document snapshot for this entity.
     */
    public function latestArchivedDocument(): MorphOne
    {
        return $this->morphOne(ArchivedDocument::class, 'documentable')->latestOfMany();
    }
}
