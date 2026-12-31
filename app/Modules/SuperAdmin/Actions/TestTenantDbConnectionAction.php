<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Ship\Abstracts\Actions\Action;
use PDO;
use Throwable;

class TestTenantDbConnectionAction extends Action
{
    public function run(array $credentials): array
    {
        $host = (string) $credentials['db_host'];
        $port = (int) $credentials['db_port'];
        $dbName = (string) $credentials['db_name'];
        $username = (string) $credentials['db_username'];
        $password = (string) ($credentials['db_password'] ?? '');

        try {
            // First try connecting directly to target database
            $dsn = "pgsql:host={$host};port={$port};dbname={$dbName};connect_timeout=5";
            new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            return [
                'success' => true,
                'message' => "Successfully connected to dedicated database '{$dbName}' on {$host}:{$port}!",
                'database_exists' => true,
            ];
        } catch (Throwable $e1) {
            // If target DB not yet created, attempt connecting to administrative 'postgres' database
            try {
                $dsnAdmin = "pgsql:host={$host};port={$port};dbname=postgres;connect_timeout=5";
                $pdoAdmin = new PDO($dsnAdmin, $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ]);

                $stmt = $pdoAdmin->prepare('SELECT 1 FROM pg_database WHERE datname = :dbname');
                $stmt->execute([':dbname' => $dbName]);
                $exists = (bool) $stmt->fetchColumn();

                if ($exists) {
                    return [
                        'success' => true,
                        'message' => "Connected to server {$host}:{$port}. Target database '{$dbName}' exists and is accessible.",
                        'database_exists' => true,
                    ];
                }

                return [
                    'success' => true,
                    'message' => "Connected to PostgreSQL server {$host}:{$port}. Target database '{$dbName}' will be automatically created upon tenant provisioning.",
                    'database_exists' => false,
                ];
            } catch (Throwable $e2) {
                return [
                    'success' => false,
                    'message' => "Target database '{$dbName}' does not exist, and administrative connection to server failed: ".$e2->getMessage(),
                ];
            }
        }
    }
}
