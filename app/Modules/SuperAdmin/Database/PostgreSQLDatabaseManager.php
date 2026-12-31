<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Database;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDO;
use Stancl\Tenancy\Contracts\TenantDatabaseManager;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Exceptions\NoConnectionSetException;

class PostgreSQLDatabaseManager implements TenantDatabaseManager
{
    protected ?string $connection = null;

    protected function database(): Connection
    {
        if ($this->connection === null) {
            throw new NoConnectionSetException(static::class);
        }

        return DB::connection($this->connection);
    }

    public function setConnection(string $connection): void
    {
        $this->connection = $connection;
    }

    public function createDatabase(TenantWithDatabase $tenant): bool
    {
        return $this->database()->statement("CREATE DATABASE \"{$tenant->database()->getName()}\" WITH TEMPLATE=template0");
    }

    public function deleteDatabase(TenantWithDatabase $tenant): bool
    {
        // Never drop external dedicated databases when deleting tenant record
        $useCustom = (bool) $tenant->getAttribute('use_custom_db');
        if ($useCustom) {
            return true;
        }

        try {
            return $this->database()->statement("DROP DATABASE \"{$tenant->database()->getName()}\"");
        } catch (\Throwable) {
            return true;
        }
    }

    public function databaseExists(string $name): bool
    {
        // 1. Standard pg_database query on template connection
        try {
            $exists = (bool) $this->database()->select("SELECT datname FROM pg_database WHERE datname = '{$name}'");
            if ($exists) {
                return true;
            }
        } catch (\Throwable) {
            // Continue to custom tenant check
        }

        // 2. If not found on template host, check if any tenant is using this DB on a dedicated remote host
        try {
            $tenant = Tenant::on('central')
                ->where('data->tenancy_db_name', $name)
                ->orWhere('id', $name)
                ->first();

            if ($tenant) {
                $host = $tenant->getAttribute('tenancy_db_host');
                $port = $tenant->getAttribute('tenancy_db_port') ?? 5432;
                $user = $tenant->getAttribute('tenancy_db_username') ?? 'postgres';
                $pass = $tenant->getAttribute('tenancy_db_password') ?? '';

                if (! empty($host)) {
                    $dsn = "pgsql:host={$host};port={$port};dbname={$name};connect_timeout=3";
                    new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

                    return true;
                }
            }
        } catch (\Throwable) {
            // Fall through
        }

        return false;
    }

    public function makeConnectionConfig(array $baseConfig, string $databaseName): array
    {
        $baseConfig['database'] = $databaseName;

        return $baseConfig;
    }
}
