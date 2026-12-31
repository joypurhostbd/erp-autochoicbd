<?php

declare(strict_types=1);

namespace App\Ship\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OutboxService
{
    /**
     * Record an event in the outbox table within the active database transaction.
     */
    public function record(string $eventType, array $payload, ?string $aggregateType = null, ?string $aggregateId = null): string
    {
        $eventId = (string) Str::uuid();
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        DB::table('outbox_events')->insert([
            'tenant_id' => $tenantId,
            'event_id' => $eventId,
            'event_type' => $eventType,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'payload' => json_encode($payload),
            'status' => 'pending',
            'retry_count' => 0,
            'max_retries' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $eventId;
    }

    /**
     * Claim a batch of pending events using row-level locking (FOR UPDATE SKIP LOCKED).
     * Returns the claimed event rows.
     *
     * @return array<object>
     */
    public function claimPending(int $limit = 50): array
    {
        $now = now();

        return DB::table('outbox_events')
            ->where(function ($query) use ($now) {
                $query->where('status', 'pending')
                    ->orWhere(function ($q) use ($now) {
                        $q->where('status', 'failed')
                            ->whereNotNull('next_retry_at')
                            ->where('next_retry_at', '<=', $now)
                            ->whereRaw('retry_count < max_retries');
                    });
            })
            ->orderBy('id')
            ->limit($limit)
            ->lock('FOR UPDATE SKIP LOCKED')
            ->get()
            ->all();
    }

    /**
     * Mark an event as processing (claimed for dispatch).
     */
    public function markProcessing(int $id): void
    {
        DB::table('outbox_events')
            ->where('id', $id)
            ->update([
                'status' => 'processing',
                'updated_at' => now(),
            ]);
    }

    /**
     * Mark an event as successfully published.
     */
    public function markPublished(int $id): void
    {
        DB::table('outbox_events')
            ->where('id', $id)
            ->update([
                'status' => 'published',
                'published_at' => now(),
                'error_message' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Mark an event as failed with exponential backoff for retry.
     * If max retries exceeded, marks as permanently failed.
     */
    public function markFailed(int $id, string $errorMessage): void
    {
        $event = DB::table('outbox_events')->where('id', $id)->first();

        if (! $event) {
            return;
        }

        $newRetryCount = ($event->retry_count ?? 0) + 1;
        $maxRetries = $event->max_retries ?? 5;

        if ($newRetryCount >= $maxRetries) {
            // Permanently failed — no more retries
            DB::table('outbox_events')
                ->where('id', $id)
                ->update([
                    'status' => 'failed',
                    'retry_count' => $newRetryCount,
                    'error_message' => mb_substr($errorMessage, 0, 1000),
                    'next_retry_at' => null,
                    'updated_at' => now(),
                ]);
        } else {
            // Schedule retry with exponential backoff: 30s, 2m, 8m, 32m, 2h8m
            $backoffSeconds = (int) (30 * pow(4, $newRetryCount - 1));

            DB::table('outbox_events')
                ->where('id', $id)
                ->update([
                    'status' => 'failed',
                    'retry_count' => $newRetryCount,
                    'error_message' => mb_substr($errorMessage, 0, 1000),
                    'next_retry_at' => now()->addSeconds($backoffSeconds),
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Cleanup old published and permanently-failed events.
     *
     * @return int Number of deleted rows
     */
    public function cleanup(int $daysToKeep = 30): int
    {
        $cutoff = now()->subDays($daysToKeep);

        return (int) DB::table('outbox_events')
            ->whereIn('status', ['published', 'failed'])
            ->where('updated_at', '<', $cutoff)
            ->delete();
    }
}
