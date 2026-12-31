<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantGitRepository;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Schema;

class DeleteTenantGitRepoAction extends Action
{
    /**
     * Delete or disconnect a dedicated Git repository from a VIP Tenant or Central Repository Pool.
     *
     * @return array{success: bool, message: string, output: string}
     */
    public function run(?int $repositoryId = null, ?string $tenantId = null): array
    {
        $logs = [];
        $deletedFromPool = false;
        $disconnectedFromTenant = false;
        $targetTenantId = $tenantId;

        $hasCatalogTable = Schema::connection('central')->hasTable('tenant_git_repositories');

        // Handle by Catalog Repository ID
        if ($repositoryId && $hasCatalogTable) {
            $catalogRepo = TenantGitRepository::on('central')->find($repositoryId);
            if ($catalogRepo) {
                $repoName = $catalogRepo->name ?: $catalogRepo->repository_url;
                if (! empty($catalogRepo->tenant_id)) {
                    $targetTenantId = (string) $catalogRepo->tenant_id;
                }

                $catalogRepo->delete();
                $deletedFromPool = true;
                $logs[] = "[OK] Removed repository '{$repoName}' (ID: {$repositoryId}) from catalog.";
            }
        }

        // Handle Tenant disconnection if a tenant ID is associated or directly specified
        if (! empty($targetTenantId)) {
            $tenant = Tenant::on('central')->find($targetTenantId);
            if ($tenant) {
                $tenant->git_repository_url = null;
                $tenant->git_branch = null;
                $tenant->git_deploy_key_public = null;
                $tenant->git_deploy_key_private = null;
                $tenant->git_last_sync_at = null;
                $tenant->git_last_deployed_commit = null;
                $tenant->save();

                $disconnectedFromTenant = true;
                $logs[] = "[OK] Disconnected dedicated Git repository from tenant '{$targetTenantId}'.";
            }

            // Also clean up any lingering catalog rows for this tenant
            if ($hasCatalogTable) {
                $deletedCount = TenantGitRepository::on('central')->where('tenant_id', $targetTenantId)->delete();
                if ($deletedCount > 0 && ! $deletedFromPool) {
                    $logs[] = "[OK] Removed {$deletedCount} catalog mapping(s) for tenant '{$targetTenantId}'.";
                }
            }
        }

        if (! $deletedFromPool && ! $disconnectedFromTenant) {
            return [
                'success' => false,
                'message' => 'Repository or Tenant record not found.',
                'output' => implode("\n", $logs),
            ];
        }

        $summaryMsg = $disconnectedFromTenant
            ? "Dedicated Git repository disconnected from tenant '{$targetTenantId}' successfully."
            : 'Dedicated Git repository removed from VIP Repository Pool successfully.';

        return [
            'success' => true,
            'message' => $summaryMsg,
            'output' => implode("\n", $logs),
        ];
    }
}
