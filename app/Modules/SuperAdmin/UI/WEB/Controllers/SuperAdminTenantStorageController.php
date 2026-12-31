<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\Backup\StorageDestinationManager;
use App\Ship\Storage\Services\StorageMigrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class SuperAdminTenantStorageController extends Controller
{
    public function __construct(
        protected StorageMigrationService $migrationService,
        protected StorageDestinationManager $destinationManager
    ) {}

    /**
     * Trigger 1-click bi-directional storage migration for a specific tenant.
     */
    public function migrate(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $tenant = Tenant::findOrFail($id);

        $validated = $request->validate([
            'target_destination_id' => 'nullable|integer|exists:backup_destinations,id',
            'target_driver' => 'nullable|string|in:local,platform_remote,custom_remote',
            'delete_source' => 'nullable|boolean',
            'verify_only' => 'nullable|boolean',
            'force' => 'nullable|boolean',
        ]);

        $target = ! empty($validated['target_destination_id'])
            ? (int) $validated['target_destination_id']
            : ($validated['target_driver'] ?? 'local');

        try {
            $result = $this->migrationService->migrate(
                $tenant,
                $target,
                [
                    'delete_source' => (bool) ($validated['delete_source'] ?? false),
                    'verify_only' => (bool) ($validated['verify_only'] ?? false),
                    'force' => (bool) ($validated['force'] ?? false),
                ]
            );

            if ($request->expectsJson()) {
                return response()->json($result);
            }

            if ($result['success']) {
                $targetLabel = $result['target_driver'];
                if (! empty($result['target_destination_id'])) {
                    $destName = BackupDestination::where('id', $result['target_destination_id'])->value('name');
                    if ($destName) {
                        $targetLabel .= " ({$destName})";
                    }
                }

                return back()->with('success', "Storage migration successful! Tenant [{$tenant->id}] now running on [{$targetLabel}]. Transferred {$result['files_transferred']} file(s).");
            }

            return back()->with('error', 'Migration completed with '.count($result['failed_files']).' error(s). Storage destination was NOT changed.');
        } catch (Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Storage migration failed: '.$e->getMessage());
        }
    }

    /**
     * Update storage settings directly from SuperAdmin.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $tenant = Tenant::findOrFail($id);

        $validated = $request->validate([
            'storage_destination_id' => 'nullable|integer|exists:backup_destinations,id',
            'storage_driver' => 'nullable|string|in:local,platform_remote,custom_remote',
            'bucket' => 'nullable|string',
            'key' => 'nullable|string',
            'secret' => 'nullable|string',
            'region' => 'nullable|string',
            'endpoint' => 'nullable|string',
            'url' => 'nullable|string',
        ]);

        if (! empty($validated['storage_destination_id'])) {
            $dest = BackupDestination::findOrFail($validated['storage_destination_id']);
            $tenant->storage_destination_id = $dest->id;
            $tenant->storage_driver = $dest->driver === 'local' ? 'local' : 'platform_remote';
        } elseif (! empty($validated['storage_driver'])) {
            $driver = $validated['storage_driver'];
            $tenant->storage_driver = $driver;

            if ($driver === 'local') {
                $tenant->storage_destination_id = BackupDestination::where('driver', 'local')->value('id');
            } elseif ($driver === 'platform_remote') {
                $tenant->storage_destination_id = BackupDestination::whereIn('driver', ['r2', 's3'])->where('is_active', true)->orderByDesc('is_default')->value('id');
            } elseif ($driver === 'custom_remote') {
                $existingConfig = (array) ($tenant->storage_config ?? []);
                $config = [
                    'bucket' => $validated['bucket'] ?? ($existingConfig['bucket'] ?? ''),
                    'key' => $validated['key'] ?? ($existingConfig['key'] ?? ''),
                    'region' => $validated['region'] ?? ($existingConfig['region'] ?? 'auto'),
                    'endpoint' => $validated['endpoint'] ?? ($existingConfig['endpoint'] ?? ''),
                    'url' => $validated['url'] ?? ($existingConfig['url'] ?? ''),
                ];

                if (! empty($validated['secret'])) {
                    $config['secret'] = Crypt::encryptString($validated['secret']);
                } elseif (! empty($existingConfig['secret'])) {
                    $config['secret'] = $existingConfig['secret'];
                }

                $tenant->storage_config = $config;
            }
        }

        $tenant->save();

        return back()->with('success', "Storage configuration updated successfully for tenant [{$tenant->id}].");
    }

    /**
     * Test connection to a tenant's active or requested storage destination.
     */
    public function testConnection(Request $request, string $id): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);

        $destinationId = $request->input('destination_id') ?: $tenant->storage_destination_id;

        if ($destinationId) {
            $destination = BackupDestination::find($destinationId);
        } else {
            $destination = $tenant->getActiveStorageDestination();
        }

        if (! $destination) {
            return response()->json([
                'success' => false,
                'message' => 'No active storage destination configured for this tenant.',
            ], 404);
        }

        $result = $this->destinationManager->testConnection($destination);

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'latency_ms' => $result['latency_ms'] ?? null,
            'destination_id' => $destination->id,
            'destination_name' => $destination->name,
            'driver' => $destination->driver,
        ]);
    }
}
