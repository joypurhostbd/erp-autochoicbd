<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions\Git;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\Git\GitManagerService;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use App\Ship\Abstracts\Actions\Action;
use App\Support\TenantDomain;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class DeployTenantDedicatedServerAction extends Action
{
    public function __construct(
        protected SshKeyManagerService $sshKeyManagerService,
        protected GitManagerService $gitManagerService
    ) {}

    /**
     * Trigger a deployment, update, or provisioning on a tenant's dedicated server or local vhost.
     *
     * @return array{success: bool, output: string, message: string}
     */
    public function run(string $tenantId, string $actionType = 'auto'): array
    {
        $tenant = Tenant::on('central')->with('domains')->findOrFail($tenantId);

        $branch = (string) ($tenant->git_branch ?: 'main');
        $targetPath = (string) ($tenant->remote_app_path ?: "/home/tenants/{$tenant->id}/public_html");
        $mode = (string) ($tenant->server_deployment_mode ?? 'remote_ssh');

        $isUpdate = $actionType === 'update' || ($actionType === 'auto' && ($tenant->server_status === 'active'));

        if ($mode === 'remote_ssh') {
            if ($isUpdate) {
                return $this->updateRemoteSsh($tenant, $branch, $targetPath);
            }

            return $this->deployRemoteSsh($tenant, $branch, $targetPath);
        }

        if ($isUpdate) {
            return $this->updateLocalVHost($tenant, $branch, $targetPath);
        }

        return $this->deployLocalVHost($tenant, $branch, $targetPath);
    }

    /**
     * Deploy to remote dedicated server via SSH / SFTP automation.
     *
     * @return array{success: bool, output: string, message: string}
     */
    protected function deployRemoteSsh(Tenant $tenant, string $branch, string $targetPath): array
    {
        $host = (string) $tenant->ssh_host;
        $port = (int) ($tenant->ssh_port ?: 22);
        $username = (string) ($tenant->ssh_username ?: 'root');
        $authType = (string) ($tenant->ssh_auth_type ?? 'key');
        $repoUrl = (string) ($tenant->git_repository_url ?? '');

        $credential = null;
        if (! empty($tenant->ssh_credential)) {
            try {
                $credential = Crypt::decryptString((string) $tenant->ssh_credential);
            } catch (\Throwable) {
                $credential = (string) $tenant->ssh_credential;
            }
        }

        if (empty($host) || empty($credential)) {
            return [
                'success' => false,
                'output' => '',
                'message' => "Missing SSH host or credentials for tenant '{$tenant->id}'.",
            ];
        }

        $logs = [];
        $logs[] = '>> ['.date('Y-m-d H:i:s')."] Starting deployment for tenant [{$tenant->id}] on [{$host}]...";

        // 1. Check if application codebase is present on remote server
        $probeResult = $this->sshKeyManagerService->executeRemoteCommand(
            $host,
            $port,
            $username,
            $authType,
            $credential,
            "[ -f \"{$targetPath}/artisan\" ] && echo 'APP_PRESENT' || echo 'APP_ABSENT'",
            15
        );

        $isAppPresent = str_contains((string) ($probeResult['output'] ?? ''), 'APP_PRESENT');
        $logs[] = '>> Remote codebase presence: '.($isAppPresent ? 'Application files detected.' : 'Application files missing. Initiating package deployment...');

        // Package codebase cleanly from HEAD
        $gitRef = 'HEAD';
        $localTempArchive = sys_get_temp_dir().DIRECTORY_SEPARATOR."deploy_{$tenant->id}_".time().'.tar.gz';
        $remoteArchive = "/tmp/deploy_{$tenant->id}.tar.gz";

        $logs[] = ">> Packaging application codebase release [{$gitRef}]...";
        $archived = $this->gitManagerService->archiveRef($gitRef, $localTempArchive);

        // Fallback: If git archive failed or produced an empty file (e.g. server deployed without git commit history)
        if (! $archived || ! file_exists($localTempArchive) || filesize($localTempArchive) < 1024) {
            $logs[] = '>> Git archive not available or empty. Generating deployment package using tar fallback...';
            @unlink($localTempArchive);

            $tarProcess = new Process([
                'tar',
                '-czf',
                $localTempArchive,
                '--exclude=.git',
                '--exclude=node_modules',
                '--exclude=vendor',
                '--exclude=.env',
                '--exclude=.env.*',
                '--exclude=storage',
                '--exclude=storage/*',
                '--exclude=bootstrap/cache/*.php',
                '--exclude=tests',
                '--exclude=scratch',
                '-C',
                base_path(),
                '.',
            ]);
            $tarProcess->setTimeout(180);
            $tarProcess->run();

            if ($tarProcess->isSuccessful() && file_exists($localTempArchive) && filesize($localTempArchive) > 1024) {
                $archived = true;
                $logs[] = '>> Deployment package generated successfully using tar fallback.';
            } else {
                $logs[] = '[WARNING] Tar fallback failed: '.trim($tarProcess->getErrorOutput());
            }
        }

        if (! $archived || ! file_exists($localTempArchive)) {
            $logs[] = '[ERROR] Failed to generate deployment archive locally.';

            return [
                'success' => false,
                'output' => implode("\n", $logs),
                'message' => "Failed to generate deployment archive for tenant '{$tenant->id}'.",
            ];
        }

        $archiveSizeMb = round(filesize($localTempArchive) / (1024 * 1024), 2);
        $logs[] = ">> Archive created ({$archiveSizeMb} MB). Uploading to remote server via SFTP...";

        $uploadResult = $this->sshKeyManagerService->uploadFile(
            $host,
            $port,
            $username,
            $authType,
            $credential,
            $localTempArchive,
            $remoteArchive,
            180
        );

        // Clean local temp file
        @unlink($localTempArchive);

        if (! $uploadResult['success']) {
            $logs[] = '[ERROR] SFTP upload failed: '.($uploadResult['error'] ?? 'Unknown error');

            return [
                'success' => false,
                'output' => implode("\n", $logs),
                'message' => "SFTP upload failed for tenant '{$tenant->id}': ".($uploadResult['error'] ?? ''),
            ];
        }

        $logs[] = '>> Archive uploaded successfully.';

        // Upload pre-compiled frontend assets if available locally
        $localBuildPath = public_path('build');
        if (File::isDirectory($localBuildPath) && File::exists($localBuildPath.DIRECTORY_SEPARATOR.'manifest.json')) {
            $localBuildArchive = sys_get_temp_dir().DIRECTORY_SEPARATOR."build_{$tenant->id}_".time().'.tar.gz';
            $remoteBuildArchive = "/tmp/build_{$tenant->id}.tar.gz";

            $tarProcess = new Process(['tar', '-czf', $localBuildArchive, '-C', $localBuildPath, '.']);
            $tarProcess->setTimeout(60);
            $tarProcess->run();

            if ($tarProcess->isSuccessful() && file_exists($localBuildArchive)) {
                $buildUploadResult = $this->sshKeyManagerService->uploadFile(
                    $host,
                    $port,
                    $username,
                    $authType,
                    $credential,
                    $localBuildArchive,
                    $remoteBuildArchive,
                    120
                );
                @unlink($localBuildArchive);
                if ($buildUploadResult['success']) {
                    $logs[] = '>> Pre-compiled frontend assets uploaded successfully.';
                }
            }
        }

        // Generate and upload isolated standalone .env with latest credentials
        $dedicatedEnv = $this->buildDedicatedEnvContent($tenant);
        $remoteEnvTemp = "/tmp/env_{$tenant->id}";
        $this->sshKeyManagerService->uploadContent(
            $host,
            $port,
            $username,
            $authType,
            $credential,
            $remoteEnvTemp,
            $dedicatedEnv,
            30
        );
        $logs[] = '>> Dedicated environment configuration prepared.';

        // Remote Execution Script
        $deployScript = <<<BASH
set -e
mkdir -p "{$targetPath}"
cd "{$targetPath}"

# Extract codebase archive if uploaded
if [ -f "/tmp/deploy_{$tenant->id}.tar.gz" ]; then
    echo ">> Extracting codebase into {$targetPath}..."
    tar --no-same-owner -xzf "/tmp/deploy_{$tenant->id}.tar.gz" -C "{$targetPath}"
    rm -f "/tmp/deploy_{$tenant->id}.tar.gz"
fi

# Extract pre-compiled frontend assets if uploaded
if [ -f "/tmp/build_{$tenant->id}.tar.gz" ]; then
    echo ">> Extracting pre-compiled frontend assets into public/build..."
    mkdir -p public/build
    tar --no-same-owner -xzf "/tmp/build_{$tenant->id}.tar.gz" -C public/build
    rm -f "/tmp/build_{$tenant->id}.tar.gz"
fi

# Fallback: Compile frontend assets if missing and npm is available
if [ ! -d "public/build" ] || [ ! -f "public/build/manifest.json" ]; then
    if command -v npm >/dev/null 2>&1; then
        echo ">> Frontend assets missing. Running npm install and npm run build..."
        npm install --no-audit --prefer-offline 2>/dev/null || npm install --no-audit
        npm run build
    else
        echo ">> [WARNING] public/build missing and npm not found on remote server."
    fi
fi

# Place and synchronize dedicated .env
if [ -f "/tmp/env_{$tenant->id}" ]; then
    if [ -f ".env" ]; then
        EXISTING_APP_KEY=$(grep '^APP_KEY=' .env 2>/dev/null | cut -d '=' -f2-)
        if [ -n "\$EXISTING_APP_KEY" ]; then
            sed -i "s|^APP_KEY=.*|APP_KEY=\$EXISTING_APP_KEY|" "/tmp/env_{$tenant->id}"
        fi
        cp .env .env.bak
    fi
    mv "/tmp/env_{$tenant->id}" .env
    echo ">> Dedicated .env synchronized with tenant configuration."
fi

# Initialize git repository if missing or configure dedicated remote
if [ ! -d ".git" ]; then
    echo ">> Initializing local git repository..."
    git init
    if [ -n "{$repoUrl}" ]; then
        git remote add origin "{$repoUrl}" 2>/dev/null || true
    fi
    git checkout -b "{$branch}" 2>/dev/null || true
else
    if [ -n "{$repoUrl}" ]; then
        git remote set-url origin "{$repoUrl}" 2>/dev/null || true
    fi
fi

# Ensure root .htaccess routes requests into public folder for Apache / OpenLiteSpeed / cPanel
if [ ! -f ".htaccess" ]; then
    echo ">> Placing root .htaccess redirect..."
    cat << 'HTACCESS' > .htaccess
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
HTACCESS
fi

# Ensure storage directories & wipe stale bootstrap cache
rm -f bootstrap/cache/*.php
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache storage/app/public
chmod -R 775 storage bootstrap/cache 2>/dev/null || chmod -R 777 storage bootstrap/cache 2>/dev/null || true
chmod -R 755 public 2>/dev/null || true

# Detect appropriate PHP binary (prefer PHP 8.4, 8.5, 8.3 >= 8.3.0)
PHP_BIN=""
for candidate in \
    /usr/bin/php8.4 /usr/bin/php8.5 /usr/bin/php8.3 \
    /usr/local/lsws/lsphp84/bin/php /usr/local/lsws/lsphp83/bin/php \
    /usr/bin/ea-php84 /usr/bin/ea-php83 \
    /www/server/php/84/bin/php /www/server/php/83/bin/php \
    /usr/bin/php /usr/local/bin/php; do
    if [ -x "\$candidate" ]; then
        ver=\$("\$candidate" -r 'echo PHP_VERSION_ID;' 2>/dev/null || echo 0)
        if [ "\$ver" -ge 80300 ]; then
            PHP_BIN="\$candidate"
            break
        fi
    fi
done

if [ -z "\$PHP_BIN" ]; then
    PHP_BIN=\$(command -v php || echo "php")
fi

echo ">> Using PHP CLI: \$PHP_BIN (\$("\$PHP_BIN" -r 'echo PHP_VERSION;' 2>/dev/null || echo 'unknown'))"
"\$PHP_BIN" -r '
    \$gd = extension_loaded("gd");
    \$webp = function_exists("imagewebp");
    echo ">> Image Processing: GD=" . (\$gd ? "OK" : "MISSING") . ", WebP=" . (\$webp ? "OK" : "MISSING") . PHP_EOL;
' 2>/dev/null || true

# Detect Composer binary and export env guards
COMPOSER_BIN=\$(command -v composer || echo "/usr/local/bin/composer")
export COMPOSER_ALLOW_SUPERUSER=1
export COMPOSER_MEMORY_LIMIT=-1

# Run composer if vendor is missing, otherwise refresh optimized autoloader
if [ ! -d "vendor" ]; then
    echo ">> Running composer install..."
    "\$PHP_BIN" "\$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist
else
    echo ">> Refreshing composer autoloader..."
    "\$PHP_BIN" "\$COMPOSER_BIN" dump-autoload --optimize --no-interaction
fi

# Pre-clear compiled configurations to guarantee dedicated .env paths are loaded
echo ">> Clearing previous application and configuration cache..."
"\$PHP_BIN" artisan optimize:clear 2>/dev/null || rm -f bootstrap/cache/*.php

# Ensure public storage symlink (AFTER vendor dependencies and artisan are ready)
if [ ! -L "public/storage" ]; then
    echo ">> Creating public storage symlink..."
    "\$PHP_BIN" artisan storage:link || true
fi

# Generate APP_KEY if missing
if ! grep -q "APP_KEY=base64:" .env 2>/dev/null; then
    echo ">> Generating application encryption key..."
    "\$PHP_BIN" artisan key:generate --force
fi

# Run database migrations (tenant schema only)
echo ">> Running database migrations..."
"\$PHP_BIN" artisan migrate --path=database/migrations/tenant --force

# Ensure base tenant roles, permissions, warehouse, and accounting data
echo ">> Ensuring base tenant permissions and roles..."
"\$PHP_BIN" artisan db:seed --class=TenantFullSeeder --force 2>&1 || true

# Refresh Laravel cache
echo ">> Refreshing application cache..."
"\$PHP_BIN" artisan optimize:clear
"\$PHP_BIN" artisan config:clear
"\$PHP_BIN" artisan route:clear
"\$PHP_BIN" artisan view:clear

# Determine target application user and group from tenant configuration
APP_USER="{$username}"
if [ "\$APP_USER" = "root" ] || [ -z "\$APP_USER" ]; then
    APP_USER=\$(stat -c '%U' "{$targetPath}" 2>/dev/null || echo "root")
fi

if [ "\$(id -u)" -eq 0 ] && [ -n "\$APP_USER" ] && [ "\$APP_USER" != "root" ] && id "\$APP_USER" >/dev/null 2>&1; then
    APP_GROUP=\$(id -gn "\$APP_USER" 2>/dev/null || echo "\$APP_USER")
    echo ">> Enforcing file ownership for application user [\${APP_USER}:\${APP_GROUP}]..."
    chown -R "\${APP_USER}:\${APP_GROUP}" "{$targetPath}" 2>/dev/null || true
fi

# Ensure standard directory and file permissions
chmod -R 755 "{$targetPath}" 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || chmod -R 777 storage bootstrap/cache 2>/dev/null || true
chmod -R 755 public 2>/dev/null || true
chmod 644 .env 2>/dev/null || true
[ -f .htaccess ] && chmod 644 .htaccess 2>/dev/null || true
[ -f public/.htaccess ] && chmod 644 public/.htaccess 2>/dev/null || true
[ -f public/index.php ] && chmod 644 public/index.php 2>/dev/null || true

# Switch off fatal exit mode so lack of root systemctl privileges never aborts deployment
set +e

# Gracefully reload web server and refresh PHP workers safely
echo ">> Gracefully reloading web server and refreshing PHP workers..."
if [ "\$(id -u)" -eq 0 ]; then
    pkill -9 -f lsphp >/dev/null 2>&1 || true
    /usr/local/lsws/bin/lswsctrl reload >/dev/null 2>&1 || /usr/local/lsws/bin/lswsctrl restart >/dev/null 2>&1 || systemctl reload lsws >/dev/null 2>&1 || true
    systemctl reload nginx >/dev/null 2>&1 || true
    systemctl reload 'php*-fpm' >/dev/null 2>&1 || true
else
    # Non-root user (e.g. cPanel / Webuzo / CloudPanel tenant account): refresh own worker processes
    pkill -u "\$(id -u)" -f lsphp >/dev/null 2>&1 || true
    pkill -u "\$(id -u)" -f php-fpm >/dev/null 2>&1 || true
    [ -d "/tmp/lshttpd" ] && touch /tmp/lshttpd/restart.txt 2>/dev/null || true
fi

echo "DEPLOY_SUCCESS"
BASH;

        $logs[] = '>> Executing remote setup pipeline (composer, migrations, optimization)...';
        $execResult = $this->sshKeyManagerService->executeRemoteCommand(
            $host,
            $port,
            $username,
            $authType,
            $credential,
            $deployScript,
            600
        );

        $output = $execResult['output'] ?? ($execResult['error'] ?? '');
        $logs[] = $output;

        $hasSuccessMarker = str_contains($output, 'DEPLOY_SUCCESS');
        $hasCacheCleared = str_contains($output, 'Configuration cache cleared successfully') || str_contains($output, 'Nothing to migrate');
        $hasFatalError = str_contains($output, 'Fatal error') || str_contains($output, 'SQLSTATE[');

        $success = ($execResult['success'] || $hasSuccessMarker || $hasCacheCleared) && ! $hasFatalError;

        if ($success) {
            $tenant->update([
                'server_status' => 'active',
                'server_provisioned_at' => now(),
                'server_error_log' => null,
            ]);
        } else {
            $tenant->update([
                'server_status' => 'failed',
                'server_error_log' => $output,
            ]);
        }

        $allLogs = implode("\n", $logs);

        return [
            'success' => $success,
            'output' => $allLogs,
            'message' => $success
                ? "Deployment to remote VPS for tenant '{$tenant->id}' on branch '{$branch}' completed successfully."
                : "Deployment to remote VPS encountered an error: {$output}",
        ];
    }

    /**
     * Fast update for remote dedicated server (conditional Git pull vs lightweight package sync).
     *
     * @return array{success: bool, output: string, message: string}
     */
    protected function updateRemoteSsh(Tenant $tenant, string $branch, string $targetPath): array
    {
        $host = (string) $tenant->ssh_host;
        $port = (int) ($tenant->ssh_port ?: 22);
        $username = (string) ($tenant->ssh_username ?: 'root');
        $authType = (string) ($tenant->ssh_auth_type ?? 'key');
        $repoUrl = (string) ($tenant->git_repository_url ?? '');

        $credential = null;
        if (! empty($tenant->ssh_credential)) {
            try {
                $credential = Crypt::decryptString((string) $tenant->ssh_credential);
            } catch (\Throwable) {
                $credential = (string) $tenant->ssh_credential;
            }
        }

        if (empty($host) || empty($credential)) {
            return [
                'success' => false,
                'output' => ">> [ERROR] Missing SSH host or credentials for tenant '{$tenant->id}'.",
                'message' => "Missing SSH host or credentials for tenant '{$tenant->id}'.",
            ];
        }

        $logs = [];
        $logs[] = '>> ['.date('Y-m-d H:i:s')."] Starting codebase update for tenant [{$tenant->id}] on [{$host}]...";

        // 1. Probe remote server for existing application presence
        $probeResult = $this->sshKeyManagerService->executeRemoteCommand(
            $host,
            $port,
            $username,
            $authType,
            $credential,
            "[ -f \"{$targetPath}/artisan\" ] && echo 'APP_PRESENT' || echo 'APP_ABSENT'",
            15
        );

        $isAppPresent = str_contains((string) ($probeResult['output'] ?? ''), 'APP_PRESENT');
        if (! $isAppPresent) {
            $logs[] = '>> Application codebase not found on remote server. Falling back to initial provisioning pipeline...';

            return $this->deployRemoteSsh($tenant, $branch, $targetPath);
        }

        // 2. Conditional Check: Does this tenant have a Git repository configured AND does remote have .git?
        $hasGitConfigured = ! empty($repoUrl);
        $hasRemoteGit = false;

        if ($hasGitConfigured) {
            $gitProbe = $this->sshKeyManagerService->executeRemoteCommand(
                $host,
                $port,
                $username,
                $authType,
                $credential,
                "[ -d \"{$targetPath}/.git\" ] && echo 'GIT_PRESENT' || echo 'GIT_ABSENT'",
                15
            );
            $hasRemoteGit = str_contains((string) ($gitProbe['output'] ?? ''), 'GIT_PRESENT');
        }

        if ($hasGitConfigured && $hasRemoteGit) {
            // Conditional Branch 1: Git-connected tenant (Fast remote git pull)
            $logs[] = ">> [Git Mode] Updating codebase via git pull for branch [{$branch}]...";

            $sshCmdPrefix = '';
            if (! empty($tenant->git_deploy_key_private)) {
                $remoteDeployKey = "/tmp/deploy_key_{$tenant->id}";
                $this->sshKeyManagerService->uploadContent(
                    $host,
                    $port,
                    $username,
                    $authType,
                    $credential,
                    $remoteDeployKey,
                    (string) $tenant->git_deploy_key_private,
                    20
                );
                $sshCmdPrefix = "chmod 600 '{$remoteDeployKey}' 2>/dev/null; export GIT_SSH_COMMAND=\"ssh -i '{$remoteDeployKey}' -o StrictHostKeyChecking=no\"; ";
            }

            $updateScript = <<<BASH
set -e
cd "{$targetPath}"
{$sshCmdPrefix}
echo ">> Fetching latest changes from origin repository..."
git remote set-url origin "{$repoUrl}" 2>/dev/null || true
git fetch origin "{$branch}" --quiet || git fetch origin --quiet
git checkout "{$branch}" 2>/dev/null || git checkout -b "{$branch}" "origin/{$branch}" 2>/dev/null || true
git pull origin "{$branch}" || git reset --hard "origin/{$branch}"

LATEST_COMMIT=$(git log -1 --format="%h - %s (%ci)" 2>/dev/null || echo "Unknown")
echo ">> Successfully updated to commit: \$LATEST_COMMIT"
BASH;
        } else {
            // Conditional Branch 2: Non-Git Standalone tenant (Lightweight application package sync)
            $logs[] = '>> [Package Sync Mode] Standalone tenant (no Git repo). Packaging updated application release...';
            $localTempArchive = sys_get_temp_dir().DIRECTORY_SEPARATOR."update_{$tenant->id}_".time().'.tar.gz';
            $remoteArchive = "/tmp/update_{$tenant->id}.tar.gz";

            $archived = false;
            $tarProcess = new Process([
                'tar',
                '-czf',
                $localTempArchive,
                '--exclude=.git',
                '--exclude=node_modules',
                '--exclude=vendor',
                '--exclude=storage',
                '--exclude=storage/*',
                '--exclude=.env',
                '--exclude=.env.*',
                '--exclude=bootstrap/cache/*.php',
                '--exclude=tests',
                '--exclude=scratch',
                '-C',
                base_path(),
                '.',
            ]);
            $tarProcess->setTimeout(120);
            $tarProcess->run();

            if ($tarProcess->isSuccessful() && file_exists($localTempArchive) && filesize($localTempArchive) > 1024) {
                $archived = true;
            }

            if (! $archived || ! file_exists($localTempArchive)) {
                $logs[] = '[ERROR] Failed to generate update package locally.';

                return [
                    'success' => false,
                    'output' => implode("\n", $logs),
                    'message' => "Failed to generate update package for tenant '{$tenant->id}'.",
                ];
            }

            $archiveSizeMb = round(filesize($localTempArchive) / (1024 * 1024), 2);
            $logs[] = ">> Lightweight package created ({$archiveSizeMb} MB). Uploading to remote server via SFTP...";

            $uploadResult = $this->sshKeyManagerService->uploadFile(
                $host,
                $port,
                $username,
                $authType,
                $credential,
                $localTempArchive,
                $remoteArchive,
                120
            );

            @unlink($localTempArchive);

            if (! $uploadResult['success']) {
                $logs[] = '[ERROR] SFTP upload failed: '.($uploadResult['error'] ?? 'Unknown error');

                return [
                    'success' => false,
                    'output' => implode("\n", $logs),
                    'message' => "SFTP upload failed for tenant '{$tenant->id}': ".($uploadResult['error'] ?? ''),
                ];
            }

            $logs[] = '>> Update package uploaded successfully. Extracting on remote server...';

            $updateScript = <<<BASH
set -e
cd "{$targetPath}"
if [ -f "{$remoteArchive}" ]; then
    echo ">> Extracting updated codebase into {$targetPath}..."
    tar --no-same-owner -xzf "{$remoteArchive}" -C "{$targetPath}"
    rm -f "{$remoteArchive}"
fi
BASH;
        }

        // 3. Append database migration and application cache refresh commands
        $finalScript = $updateScript."\n".<<<BASH
# Detect appropriate PHP binary (>= 8.3.0)
PHP_BIN=""
for candidate in \
    /usr/bin/php8.4 /usr/bin/php8.5 /usr/bin/php8.3 \
    /usr/local/lsws/lsphp84/bin/php /usr/local/lsws/lsphp83/bin/php \
    /usr/bin/ea-php84 /usr/bin/ea-php83 \
    /www/server/php/84/bin/php /www/server/php/83/bin/php \
    /usr/bin/php /usr/local/bin/php; do
    if [ -x "\$candidate" ]; then
        ver=\$("\$candidate" -r 'echo PHP_VERSION_ID;' 2>/dev/null || echo 0)
        if [ "\$ver" -ge 80300 ]; then
            PHP_BIN="\$candidate"
            break
        fi
    fi
done

if [ -z "\$PHP_BIN" ]; then
    PHP_BIN=\$(command -v php || echo "php")
fi

echo ">> Using PHP CLI: \$PHP_BIN (\$("\$PHP_BIN" -r 'echo PHP_VERSION;' 2>/dev/null || echo 'unknown'))"

# Ensure storage directories & wipe stale bootstrap cache
rm -f bootstrap/cache/*.php
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache storage/app/public
chmod -R 775 storage bootstrap/cache 2>/dev/null || chmod -R 777 storage bootstrap/cache 2>/dev/null || true

# Pre-clear compiled configurations to guarantee dedicated .env paths are loaded
echo ">> Clearing previous application and configuration cache..."
"\$PHP_BIN" artisan optimize:clear 2>/dev/null || rm -f bootstrap/cache/*.php

# Run database migrations (tenant schema only)
echo ">> Running tenant database migrations..."
"\$PHP_BIN" artisan migrate --path=database/migrations/tenant --force

# Refresh Laravel cache
echo ">> Refreshing application cache..."
"\$PHP_BIN" artisan optimize:clear
"\$PHP_BIN" artisan config:clear
"\$PHP_BIN" artisan route:clear
"\$PHP_BIN" artisan view:clear

# Clean temporary deploy keys if any
rm -f /tmp/deploy_key_{$tenant->id} 2>/dev/null || true

# Determine target application user and group from tenant configuration
APP_USER="{$username}"
if [ "\$APP_USER" = "root" ] || [ -z "\$APP_USER" ]; then
    APP_USER=\$(stat -c '%U' "{$targetPath}" 2>/dev/null || echo "root")
fi

if [ "\$(id -u)" -eq 0 ] && [ -n "\$APP_USER" ] && [ "\$APP_USER" != "root" ] && id "\$APP_USER" >/dev/null 2>&1; then
    APP_GROUP=\$(id -gn "\$APP_USER" 2>/dev/null || echo "\$APP_USER")
    echo ">> Enforcing file ownership for application user [\${APP_USER}:\${APP_GROUP}]..."
    chown -R "\${APP_USER}:\${APP_GROUP}" "{$targetPath}" 2>/dev/null || true
fi

# Ensure standard directory and file permissions
chmod -R 755 "{$targetPath}" 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || chmod -R 777 storage bootstrap/cache 2>/dev/null || true
chmod -R 755 public 2>/dev/null || true
chmod 644 .env 2>/dev/null || true
[ -f .htaccess ] && chmod 644 .htaccess 2>/dev/null || true
[ -f public/.htaccess ] && chmod 644 public/.htaccess 2>/dev/null || true
[ -f public/index.php ] && chmod 644 public/index.php 2>/dev/null || true

# Switch off fatal exit mode so lack of root systemctl privileges never aborts update
set +e

# Gracefully reload web server and refresh PHP workers safely
echo ">> Gracefully reloading web server and refreshing PHP workers..."
if [ "\$(id -u)" -eq 0 ]; then
    pkill -9 -f lsphp >/dev/null 2>&1 || true
    /usr/local/lsws/bin/lswsctrl reload >/dev/null 2>&1 || /usr/local/lsws/bin/lswsctrl restart >/dev/null 2>&1 || systemctl reload lsws >/dev/null 2>&1 || true
    systemctl reload nginx >/dev/null 2>&1 || true
    systemctl reload 'php*-fpm' >/dev/null 2>&1 || true
else
    # Non-root user (e.g. cPanel / Webuzo / CloudPanel tenant account): refresh own worker processes
    pkill -u "\$(id -u)" -f lsphp >/dev/null 2>&1 || true
    pkill -u "\$(id -u)" -f php-fpm >/dev/null 2>&1 || true
    [ -d "/tmp/lshttpd" ] && touch /tmp/lshttpd/restart.txt 2>/dev/null || true
fi

echo "UPDATE_SUCCESS"
BASH;

        $logs[] = '>> Executing update pipeline on remote server...';
        $execResult = $this->sshKeyManagerService->executeRemoteCommand(
            $host,
            $port,
            $username,
            $authType,
            $credential,
            $finalScript,
            300
        );

        $output = $execResult['output'] ?? ($execResult['error'] ?? '');
        $logs[] = $output;

        $hasSuccessMarker = str_contains($output, 'UPDATE_SUCCESS');
        $hasCacheCleared = str_contains($output, 'Configuration cache cleared successfully') || str_contains($output, 'Nothing to migrate');
        $hasFatalError = str_contains($output, 'Fatal error') || str_contains($output, 'SQLSTATE[');

        $success = ($execResult['success'] || $hasSuccessMarker || $hasCacheCleared) && ! $hasFatalError;

        if ($success) {
            $tenant->update([
                'server_status' => 'active',
                'git_last_sync_at' => now(),
                'server_error_log' => null,
            ]);
        } else {
            $tenant->update([
                'server_error_log' => $output,
            ]);
        }

        $allLogs = implode("\n", $logs);

        return [
            'success' => $success,
            'output' => $allLogs,
            'message' => $success
                ? "Codebase update for tenant '{$tenant->id}' completed successfully."
                : "Codebase update encountered an error: {$output}",
        ];
    }

    /**
     * Fast update for local VHost directory.
     *
     * @return array{success: bool, output: string, message: string}
     */
    protected function updateLocalVHost(Tenant $tenant, string $branch, string $targetPath): array
    {
        $hasGit = File::isDirectory($targetPath.DIRECTORY_SEPARATOR.'.git');
        $repoUrl = (string) ($tenant->git_repository_url ?: '');

        if (! empty($repoUrl) && $hasGit) {
            $process = new Process(['git', 'pull', 'origin', $branch], $targetPath);
            $process->setTimeout(60);
            $process->run();
            $output = trim($process->getOutput().' '.$process->getErrorOutput());
            $success = $process->isSuccessful();
        } else {
            // Local standalone update: synchronize application code files (exclude vendor, storage, .env)
            File::copyDirectory(base_path('app'), $targetPath.DIRECTORY_SEPARATOR.'app');
            File::copyDirectory(base_path('bootstrap'), $targetPath.DIRECTORY_SEPARATOR.'bootstrap');
            File::copyDirectory(base_path('config'), $targetPath.DIRECTORY_SEPARATOR.'config');
            File::copyDirectory(base_path('database'), $targetPath.DIRECTORY_SEPARATOR.'database');
            File::copyDirectory(base_path('resources'), $targetPath.DIRECTORY_SEPARATOR.'resources');
            File::copyDirectory(base_path('routes'), $targetPath.DIRECTORY_SEPARATOR.'routes');
            if (File::exists(base_path('artisan'))) {
                File::copy(base_path('artisan'), $targetPath.DIRECTORY_SEPARATOR.'artisan');
            }
            $output = 'Local application files synchronized.';
            $success = true;
        }

        $tenant->update([
            'server_status' => 'active',
            'git_last_sync_at' => now(),
            'server_error_log' => null,
        ]);

        return [
            'success' => $success,
            'output' => $output,
            'message' => "Local codebase update for tenant '{$tenant->id}' completed.",
        ];
    }

    /**
     * Deploy to local VHost directory.
     *
     * @return array{success: bool, output: string, message: string}
     */
    protected function deployLocalVHost(Tenant $tenant, string $branch, string $targetPath): array
    {
        if (! File::isDirectory($targetPath)) {
            File::makeDirectory($targetPath, 0755, true, true);
        }

        $repoUrl = (string) ($tenant->git_repository_url ?: '');
        $hasGit = File::isDirectory($targetPath.DIRECTORY_SEPARATOR.'.git');

        if (! empty($repoUrl) && ! $hasGit) {
            $process = new Process(['git', 'clone', '-b', $branch, '--', $repoUrl, '.'], $targetPath);
            $process->setTimeout(180);
            $process->run();
            $output = trim($process->getOutput().' '.$process->getErrorOutput());
            $success = $process->isSuccessful();
        } elseif (! empty($repoUrl) && $hasGit) {
            $process = new Process(['git', 'pull', 'origin', $branch], $targetPath);
            $process->setTimeout(120);
            $process->run();
            $output = trim($process->getOutput().' '.$process->getErrorOutput());
            $success = $process->isSuccessful();
        } else {
            // Local standalone release: If no git repository is specified, synchronize application files
            $isAppPresent = File::exists($targetPath.DIRECTORY_SEPARATOR.'artisan');
            if (! $isAppPresent) {
                File::copyDirectory(base_path('app'), $targetPath.DIRECTORY_SEPARATOR.'app');
                File::copyDirectory(base_path('bootstrap'), $targetPath.DIRECTORY_SEPARATOR.'bootstrap');
                File::copyDirectory(base_path('config'), $targetPath.DIRECTORY_SEPARATOR.'config');
                File::copyDirectory(base_path('database'), $targetPath.DIRECTORY_SEPARATOR.'database');
                File::copyDirectory(base_path('public'), $targetPath.DIRECTORY_SEPARATOR.'public');
                File::copyDirectory(base_path('resources'), $targetPath.DIRECTORY_SEPARATOR.'resources');
                File::copyDirectory(base_path('routes'), $targetPath.DIRECTORY_SEPARATOR.'routes');
                if (File::exists(base_path('artisan'))) {
                    File::copy(base_path('artisan'), $targetPath.DIRECTORY_SEPARATOR.'artisan');
                }
                if (File::exists(base_path('composer.json'))) {
                    File::copy(base_path('composer.json'), $targetPath.DIRECTORY_SEPARATOR.'composer.json');
                }
            }
            $output = 'Local standalone application structure initialized.';
            $success = true;
        }

        // Synchronize dedicated .env
        File::put($targetPath.DIRECTORY_SEPARATOR.'.env', $this->buildDedicatedEnvContent($tenant));

        // Ensure clean bootstrap cache and storage directory structure
        File::ensureDirectoryExists($targetPath.DIRECTORY_SEPARATOR.'bootstrap/cache', 0775);
        foreach (File::glob($targetPath.DIRECTORY_SEPARATOR.'bootstrap/cache/*.php') as $cacheFile) {
            @unlink($cacheFile);
        }

        File::ensureDirectoryExists($targetPath.DIRECTORY_SEPARATOR.'storage/framework/cache/data', 0775);
        File::ensureDirectoryExists($targetPath.DIRECTORY_SEPARATOR.'storage/framework/sessions', 0775);
        File::ensureDirectoryExists($targetPath.DIRECTORY_SEPARATOR.'storage/framework/views', 0775);
        File::ensureDirectoryExists($targetPath.DIRECTORY_SEPARATOR.'storage/logs', 0775);
        File::ensureDirectoryExists($targetPath.DIRECTORY_SEPARATOR.'storage/app/public', 0775);

        if ($success) {
            $tenant->update([
                'server_status' => 'active',
                'server_provisioned_at' => now(),
            ]);
        }

        return [
            'success' => $success,
            'output' => $output,
            'message' => $success
                ? "Local VHost deployment for tenant '{$tenant->id}' on branch '{$branch}' completed."
                : "Local VHost deployment failed: {$output}",
        ];
    }

    /**
     * Build standalone .env content for dedicated tenant runtime.
     */
    protected function buildDedicatedEnvContent(Tenant $tenant): string
    {
        $centralDomains = TenantDomain::centralDomainsFromEnv();
        $centralDomain = ! empty($centralDomains) ? $centralDomains[0] : (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'maccpro.com');
        $primaryDomain = null;
        try {
            $primaryDomain = $tenant->relationLoaded('domains')
                ? $tenant->domains->first()?->domain
                : $tenant->domains()->first()?->domain;
        } catch (\Throwable) {
            $primaryDomain = null;
        }
        $domain = (string) ($primaryDomain ?? "{$tenant->id}.{$centralDomain}");

        $dbConnection = (string) ($tenant->tenancy_db_connection ?: (config('database.connections.tenant_template.driver') ?: 'pgsql'));
        $defaultPort = in_array($dbConnection, ['mysql', 'mariadb'], true) ? 3306 : 5432;
        $defaultDbHost = config('database.connections.tenant_template.host')
            ?: config('database.connections.central.host')
            ?: (config("database.connections.{$dbConnection}.host") ?: env('DB_HOST', '127.0.0.1'));
        $dbHost = $tenant->tenancy_db_host ?: $defaultDbHost;
        $dbPort = $tenant->tenancy_db_port ?: $defaultPort;
        $dbName = $tenant->getDatabaseName();
        $dbUser = $tenant->tenancy_db_username ?: ($dbConnection === 'pgsql' ? 'postgres' : 'root');
        $dbPass = $tenant->tenancy_db_password ?: '';
        $escapedDbPass = addcslashes($dbPass, '"\\$');

        $isActive = ($tenant->is_active ?? true) ? 'true' : 'false';
        $isSuspended = ($tenant->is_suspended ?? false) ? 'true' : 'false';
        $suspensionReason = addcslashes((string) ($tenant->suspension_reason ?? ''), '"\\$');
        $plan = (string) ($tenant->plan ?: 'pro');
        $subscriptionEndsAt = $tenant->subscription_ends_at ? $tenant->subscription_ends_at->toDateTimeString() : '';
        $trialEndsAt = $tenant->trial_ends_at ? $tenant->trial_ends_at->toDateTimeString() : '';
        $limitsData = ! empty($tenant->resource_limits) ? $tenant->resource_limits : Tenant::getDefaultLimitsForPlan($plan);
        $safeLimitsJson = json_encode($limitsData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $safeLimitsJson = str_replace("'", "\\'", $safeLimitsJson);
        $adminName = addcslashes((string) ($tenant->admin_name ?: 'Admin'), '"\\$');
        $adminEmail = (string) ($tenant->admin_email ?: "{$tenant->id}@{$centralDomain}");

        $planModel = $tenant->getPlanModel();
        $modules = $planModel ? $planModel->modules->pluck('slug')->toArray() : ['*'];
        $modulesCsv = implode(',', $modules);

        $storageDriver = (string) ($tenant->storage_driver ?: 'local');
        $destination = $tenant->getActiveStorageDestination();

        $filesystemDisk = 'local';
        $tenantDisk = 'public';
        $r2Key = '';
        $r2Secret = '';
        $r2Bucket = '';
        $r2Endpoint = '';
        $r2Url = '';
        $s3Key = '';
        $s3Secret = '';
        $s3Bucket = '';
        $s3Endpoint = '';
        $s3Region = 'auto';
        $s3Url = '';
        $standaloneStorageDestDriver = 'local';
        $standaloneStorageBucket = '';
        $standaloneStorageHost = '';

        if ($storageDriver === 'platform_remote' || in_array($storageDriver, ['r2', 's3'], true)) {
            if ($destination && in_array($destination->driver, ['r2', 's3'], true)) {
                $filesystemDisk = $destination->driver;
                $tenantDisk = $destination->driver;
                $standaloneStorageDestDriver = $destination->driver;
                $standaloneStorageBucket = (string) ($destination->root_path ?: 'maccpro-backups');
                $standaloneStorageHost = (string) ($destination->host ?: '');

                if ($destination->driver === 'r2') {
                    $r2Key = (string) $destination->username;
                    $r2Secret = (string) $destination->decrypted_password;
                    $r2Bucket = $standaloneStorageBucket;
                    $r2Endpoint = $standaloneStorageHost;
                    $r2Url = (string) ($tenant->storage_public_url ?: (config('filesystems.disks.r2.url') ?: ''));
                } else {
                    $s3Key = (string) $destination->username;
                    $s3Secret = (string) $destination->decrypted_password;
                    $s3Bucket = $standaloneStorageBucket;
                    $s3Endpoint = $standaloneStorageHost;
                    $s3Region = ! empty($destination->port) ? (string) $destination->port : 'us-east-1';
                    $s3Url = (string) ($tenant->storage_public_url ?: (config('filesystems.disks.s3.url') ?: ''));
                }
            }
        } elseif ($storageDriver === 'custom_remote' && ! empty($tenant->storage_config)) {
            $config = (array) $tenant->storage_config;
            $filesystemDisk = 's3';
            $tenantDisk = 's3';
            $standaloneStorageDestDriver = 's3';
            $s3Key = (string) ($config['key'] ?? '');
            $s3Secret = (string) ($config['secret'] ?? '');
            try {
                $s3Secret = Crypt::decryptString($s3Secret);
            } catch (\Throwable) {
                // Keep value
            }
            $s3Bucket = (string) ($config['bucket'] ?? '');
            $s3Endpoint = (string) ($config['endpoint'] ?? '');
            $s3Region = (string) ($config['region'] ?? 'auto');
            $s3Url = (string) ($config['url'] ?? '');
            $standaloneStorageBucket = $s3Bucket;
            $standaloneStorageHost = $s3Endpoint;
        }

        $escapedR2Secret = addcslashes($r2Secret, '"\\$');
        $escapedS3Secret = addcslashes($s3Secret, '"\\$');
        $centralApiUrl = rtrim((string) (config('central.api_url') ?: config('app.url')), '/');
        $centralHost = parse_url($centralApiUrl, PHP_URL_HOST) ?: '';
        if (preg_match('/(\.test|\.local|localhost|127\.0\.0\.1)$/i', $centralHost)) {
            if (! preg_match('/(\.test|\.local|localhost|127\.0\.0\.1)$/i', $centralDomain)) {
                $centralApiUrl = "https://{$centralDomain}";
            }
        }
        $centralApiToken = $tenant->getOrCreateCentralApiToken();

        return <<<ENV
APP_NAME="MAccPro ERP - {$tenant->id}"
APP_DOMAIN="{$domain}"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://{$domain}
CENTRAL_DOMAIN={$centralDomain}

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_DAILY_DAYS=30
LOG_LEVEL=info

DB_CONNECTION={$dbConnection}
DB_HOST={$dbHost}
DB_PORT={$dbPort}
DB_DATABASE={$dbName}
DB_USERNAME={$dbUser}
DB_PASSWORD="{$escapedDbPass}"

SESSION_DRIVER=database
SESSION_LIFETIME=120
FILESYSTEM_DISK={$filesystemDisk}
TENANT_DISK={$tenantDisk}
QUEUE_CONNECTION=sync
CACHE_STORE=file

# Cloudflare R2 Object Storage
CLOUDFLARE_R2_ACCESS_KEY_ID="{$r2Key}"
CLOUDFLARE_R2_SECRET_ACCESS_KEY="{$escapedR2Secret}"
CLOUDFLARE_R2_BUCKET="{$r2Bucket}"
CLOUDFLARE_R2_ENDPOINT="{$r2Endpoint}"
CLOUDFLARE_R2_URL="{$r2Url}"
CLOUDFLARE_R2_USE_PATH_STYLE_ENDPOINT=true

# Amazon S3 / S3-Compatible Cloud Storage
AWS_ACCESS_KEY_ID="{$s3Key}"
AWS_SECRET_ACCESS_KEY="{$escapedS3Secret}"
AWS_DEFAULT_REGION="{$s3Region}"
AWS_BUCKET="{$s3Bucket}"
AWS_URL="{$s3Url}"
AWS_ENDPOINT="{$s3Endpoint}"
AWS_USE_PATH_STYLE_ENDPOINT=true

# Dedicated Standalone Tenancy & Central Subscription
TENANCY_STANDALONE_MODE=true
TENANCY_STANDALONE_TENANT_ID={$tenant->id}
TENANCY_STANDALONE_IS_ACTIVE={$isActive}
TENANCY_STANDALONE_IS_SUSPENDED={$isSuspended}
TENANCY_STANDALONE_SUSPENSION_REASON="{$suspensionReason}"
TENANCY_STANDALONE_PLAN="{$plan}"
TENANCY_STANDALONE_SUBSCRIPTION_ENDS_AT="{$subscriptionEndsAt}"
TENANCY_STANDALONE_TRIAL_ENDS_AT="{$trialEndsAt}"
TENANCY_STANDALONE_RESOURCE_LIMITS='{$safeLimitsJson}'
TENANCY_STANDALONE_MODULES="{$modulesCsv}"
TENANCY_STANDALONE_ADMIN_NAME="{$adminName}"
TENANCY_STANDALONE_ADMIN_EMAIL="{$adminEmail}"
TENANCY_STANDALONE_STORAGE_DRIVER="{$storageDriver}"
TENANCY_STANDALONE_STORAGE_DESTINATION_ID="{$tenant->storage_destination_id}"
TENANCY_STANDALONE_STORAGE_DESTINATION_DRIVER="{$standaloneStorageDestDriver}"
TENANCY_STANDALONE_STORAGE_BUCKET="{$standaloneStorageBucket}"
TENANCY_STANDALONE_STORAGE_HOST="{$standaloneStorageHost}"

# Central Platform API Gateway Integration
CENTRAL_PLATFORM_DRIVER=http
CENTRAL_API_URL="{$centralApiUrl}"
CENTRAL_TENANT_ID="{$tenant->id}"
CENTRAL_API_TOKEN="{$centralApiToken}"
CENTRAL_API_VERIFY_SSL=true
ENV;
    }
}
