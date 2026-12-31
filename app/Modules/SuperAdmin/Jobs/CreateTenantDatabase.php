<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use PDO;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Events\CreatingDatabase;
use Stancl\Tenancy\Events\DatabaseCreated;

class CreateTenantDatabase implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public TenantWithDatabase $tenant
    ) {}

    public function handle(): void
    {
        event(new CreatingDatabase($this->tenant));

        if (app()->environment('testing') && config('database.default') === 'sqlite') {
            event(new DatabaseCreated($this->tenant));

            return;
        }

        $dbName = method_exists($this->tenant, 'getDatabaseName')
            ? $this->tenant->getDatabaseName()
            : $this->tenant->database()->getName();

        $tenantHost = $this->tenant->getAttribute('tenancy_db_host') ?: $this->tenant->getInternal('db_host');
        $tenantPort = $this->tenant->getAttribute('tenancy_db_port') ?: $this->tenant->getInternal('db_port');
        $tenantUser = $this->tenant->getAttribute('tenancy_db_username') ?: $this->tenant->getInternal('db_username');
        $tenantPass = $this->tenant->getAttribute('tenancy_db_password') ?: $this->tenant->getInternal('db_password');
        $useCustomDb = (bool) ($this->tenant->getAttribute('use_custom_db') ?: $this->tenant->getInternal('use_custom_db'));

        if ($useCustomDb && ! empty($tenantHost)) {
            $dbHost = (string) $tenantHost;
            $dbPort = (int) ($tenantPort ?: 5432);
            $dbUser = (string) ($tenantUser ?: 'postgres');
            $dbPass = (string) ($tenantPass ?? '');
        } else {
            $dbHost = ! empty($tenantHost) ? (string) $tenantHost : config('database.connections.tenant_template.host', config('database.connections.central.host', '127.0.0.1'));
            $dbPort = ! empty($tenantPort) ? (int) $tenantPort : (int) config('database.connections.tenant_template.port', config('database.connections.central.port', 5432));
            $dbUser = ! empty($tenantUser) ? (string) $tenantUser : config('database.connections.tenant_template.username', config('database.connections.central.username', 'postgres'));
            $dbPass = ! empty($tenantPass) ? (string) $tenantPass : config('database.connections.tenant_template.password', config('database.connections.central.password', ''));
        }

        Log::info("CreateTenantDatabase: Checking target database '{$dbName}' on host {$dbHost}:{$dbPort} as user '{$dbUser}'");

        // 1. Direct Target DB Check:
        // When using a dedicated database already created for the tenant, direct connection succeeds.
        // No administrative CREATE DATABASE privilege is needed or attempted.
        $targetDsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$dbName};connect_timeout=5";
        try {
            $pdoTarget = new PDO($targetDsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            Log::info("CreateTenantDatabase: Dedicated database '{$dbName}' already exists and is directly accessible on {$dbHost}:{$dbPort}. Skipping CREATE DATABASE.");
            event(new DatabaseCreated($this->tenant));

            return;
        } catch (\Throwable $targetConnError) {
            Log::info("CreateTenantDatabase: Direct connection to target database '{$dbName}' failed ({$targetConnError->getMessage()}). Attempting administrative creation via template database.");
        }

        // 2. Administrative Template DB Check & Creation:
        $templateDb = config('database.connections.tenant_template.database', 'postgres');
        $dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$templateDb};connect_timeout=5";

        try {
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            // Check if database exists
            $stmt = $pdo->prepare('SELECT 1 FROM pg_database WHERE datname = :dbname');
            $stmt->execute([':dbname' => $dbName]);
            $exists = (bool) $stmt->fetchColumn();

            if (! $exists) {
                $pdo->exec("CREATE DATABASE \"{$dbName}\"");
                Log::info("CreateTenantDatabase: Successfully created database {$dbName} on {$dbHost}:{$dbPort}");
            } else {
                Log::info("CreateTenantDatabase: Database {$dbName} already exists on {$dbHost}:{$dbPort}, skipping creation");
            }
        } catch (\Throwable $e) {
            Log::error("CreateTenantDatabase: Administrative CREATE DATABASE query on {$dbHost} failed: ".$e->getMessage());

            // Verify if target database is directly accessible despite administrative check error
            try {
                $pdoCheck = new PDO($targetDsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ]);
                Log::info("CreateTenantDatabase: Database {$dbName} is accessible directly despite administrative error.");
                event(new DatabaseCreated($this->tenant));

                return;
            } catch (\Throwable $checkError) {
                // Ignore check error and throw original exception
            }

            throw new \RuntimeException("Failed to create tenant database '{$dbName}' on {$dbHost}: ".$e->getMessage(), 0, $e);
        }

        event(new DatabaseCreated($this->tenant));
    }
}
