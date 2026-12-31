<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup;

use App\Modules\SuperAdmin\Models\SystemBackup;
use Illuminate\Support\Str;

class BackupChainManager
{
    /**
     * Resolve parent backup for an incremental backup request.
     *
     * @param  string  $scope  system_wide, central_only, single_tenant
     */
    public function resolveParentForIncremental(string $scope, ?string $tenantId = null): ?SystemBackup
    {
        return SystemBackup::query()
            ->where('scope', $scope)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId), fn ($q) => $q->whereNull('tenant_id'))
            ->where('status', 'completed')
            ->orderBy('id', 'desc')
            ->first();
    }

    /**
     * Resolve the complete chronological chain required to restore a backup.
     * Given an incremental backup, walks up the parent_id tree to find the root full backup,
     * then returns [RootFull, Inc1, Inc2, ..., TargetBackup].
     *
     * @return SystemBackup[]
     */
    public function resolveRestoreChain(SystemBackup $targetBackup): array
    {
        $chain = [];
        $current = $targetBackup;

        while ($current) {
            array_unshift($chain, $current);

            if ($current->mode === 'full' || ! $current->parent_id) {
                break;
            }

            $current = SystemBackup::find($current->parent_id);
        }

        return $chain;
    }

    /**
     * Generate or inherit chain parameters.
     *
     * @param  string  $mode  'full' or 'incremental'
     * @return array [chain_id => string, chain_sequence => int, parent_id => int|null]
     */
    public function resolveChainMeta(string $mode, ?SystemBackup $parent = null): array
    {
        if ($mode === 'incremental' && $parent) {
            return [
                'chain_id' => $parent->chain_id,
                'chain_sequence' => $parent->chain_sequence + 1,
                'parent_id' => $parent->id,
            ];
        }

        // Fresh chain
        return [
            'chain_id' => (string) Str::uuid(),
            'chain_sequence' => 0,
            'parent_id' => null,
        ];
    }

    /**
     * Check if a backup has active dependent children (Parent-Protection Matrix).
     */
    public function hasActiveDependentChildren(SystemBackup $backup, int $maxDays = 30): bool
    {
        if ($backup->mode !== 'full') {
            return false;
        }

        return SystemBackup::query()
            ->where('parent_id', $backup->id)
            ->where('created_at', '>=', now()->subDays($maxDays))
            ->exists();
    }
}
