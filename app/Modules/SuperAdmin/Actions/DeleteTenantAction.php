<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class DeleteTenantAction extends Action
{
    /**
     * Execute tenant deletion including PostgreSQL connection termination & DB drop.
     *
     * @return string Deleted Tenant ID
     */
    public function run(Tenant $tenant): string
    {
        $tenantId = (string) $tenant->id;
        $dbPrefix = config('tenancy.database.prefix', 'tenant');
        $dbName = $dbPrefix.$tenantId;
        $cleanDbName = preg_replace('/[^a-zA-Z0-9_]/', '', $dbName);

        Log::info("Starting DeleteTenantAction for tenant: {$tenantId} (DB: {$cleanDbName})");

        // Step 1: Terminate active connections to tenant DB
        if (! empty($cleanDbName)) {
            try {
                $centralConnection = DB::connection(config('tenancy.database.central_connection', 'central'));
                $centralConnection->statement(
                    "SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = '{$cleanDbName}' AND pid <> pg_backend_pid()"
                );
                Log::info("Terminated active PostgreSQL connections for tenant database: {$cleanDbName}");
            } catch (\Throwable $e) {
                Log::warning("Could not terminate connections for database {$cleanDbName}: ".$e->getMessage());
            }
        }

        // Step 2: Delete domains and tenant model
        $tenant->domains()->delete();
        $tenant->delete();

        // Step 3: Explicitly drop tenant database if it exists
        if (! empty($cleanDbName)) {
            try {
                $centralConnection = DB::connection(config('tenancy.database.central_connection', 'central'));
                $pdo = $centralConnection->getPdo();

                $stmt = $pdo->prepare('SELECT 1 FROM pg_database WHERE datname = ?');
                $stmt->execute([$cleanDbName]);

                if ($stmt->rowCount() > 0) {
                    $centralConnection->statement("DROP DATABASE IF EXISTS \"{$cleanDbName}\"");
                    Log::info("Explicitly dropped PostgreSQL database: {$cleanDbName}");
                }
            } catch (\Throwable $dbError) {
                Log::warning("Could not drop PostgreSQL database {$cleanDbName}: ".$dbError->getMessage());
            }
        }

        Log::info("Completed DeleteTenantAction for tenant: {$tenantId}");

        return $tenantId;
    }

    public function htmlResponse($tenantId = null)
    {
        $routeName = Route::has('super-admin.tenants')
            ? 'super-admin.tenants'
            : (Route::has('superadmin.tenants.index') ? 'superadmin.tenants.index' : 'super-admin.tenants');

        return redirect()->route($routeName)
            ->with('success', "Tenant '{$tenantId}' and its database deleted successfully.");
    }

    public function jsonResponse($tenantId = null, $status = 200)
    {
        return response()->json([
            'message' => "Tenant '{$tenantId}' deleted successfully.",
            'tenant_id' => $tenantId,
        ], $status);
    }
}
