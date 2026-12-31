<?php

declare(strict_types=1);

namespace App\Ship\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class IdempotencyService
{
    /**
     * Checks if the event has already been processed. If not, marks it as processed atomically.
     * Returns true if newly marked (proceed), false if already processed (skip).
     */
    public function tryProcess(string $eventId, string $eventType, ?string $aggregateType = null, ?string $aggregateId = null): bool
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        try {
            $inserted = DB::table('processed_events')->insertOrIgnore([
                'tenant_id' => $tenantId,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'aggregate_type' => $aggregateType,
                'aggregate_id' => $aggregateId,
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $inserted > 0;
        } catch (QueryException $e) {
            // Infrastructure failure — must NOT silently skip processing
            throw $e;
        }
    }
}
