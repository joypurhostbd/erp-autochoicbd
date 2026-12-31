<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Dtos\CreateTenantDto;
use App\Modules\SuperAdmin\Jobs\ProvisionDedicatedServerJob;
use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantGitRepository;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateTenantAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(CreateTenantDto|array $data): array
    {
        if (! app()->runningUnitTests()) {
            @set_time_limit(300);
            if (function_exists('ignore_user_abort')) {
                @ignore_user_abort(true);
            }
        }

        $dto = $data instanceof CreateTenantDto ? $data : CreateTenantDto::fromArray($data);

        // 1. Verify or generate invoice for paid plan
        $invoice = null;
        if (! empty($dto->invoiceId)) {
            $invoice = Invoice::on('central')->findOrFail($dto->invoiceId);
            if (! $invoice->isPaid() && $invoice->status !== Invoice::STATUS_PARTIAL) {
                throw ValidationException::withMessages([
                    'error' => 'Invoice must be paid before creating tenant.',
                ]);
            }
        } elseif (empty($dto->partnerId) && ! empty($dto->plan)) {
            $plan = Plan::on('central')->where('slug', $dto->plan)->first();
            if ($plan && (float) $plan->price > 0) {
                // Prepare pending invoice
                $invoice = Invoice::on('central')->create([
                    'tenant_id' => null,
                    'tenant_name' => $dto->id,
                    'tenant_domain' => $dto->domain,
                    'plan_slug' => $dto->plan,
                    'plan_name' => $plan->name,
                    'subtotal' => $plan->price,
                    'tax_rate' => 0,
                    'tax_amount' => 0,
                    'discount_rate' => 0,
                    'discount_amount' => 0,
                    'total_amount' => $plan->price,
                    'due_amount' => $plan->price,
                    'status' => Invoice::STATUS_PENDING,
                    'billing_email' => $dto->contactEmail ?? ($dto->adminEmail ?? null),
                    'billing_phone' => $dto->contactPhone ?? null,
                    'notes' => $dto->notes ?? null,
                    'invoice_date' => now(),
                    'due_date' => now()->addDays(30),
                ]);

                return [
                    'status' => 'invoice_required',
                    'invoice' => $invoice,
                    'pending_tenant_data' => $dto->toArray(),
                ];
            }
        }

        // 2. Resolve Central User for Tenant Owner
        if ($dto->accountType === 'existing' && ! empty($dto->existingUserId)) {
            $centralUser = User::on('central')->findOrFail($dto->existingUserId);
            $adminName = $centralUser->name;
            $adminEmail = $centralUser->email;
            $adminPasswordHash = $centralUser->password;
        } else {
            $adminName = $dto->adminName ?? 'Admin';
            $adminEmail = $dto->adminEmail ?? ($dto->id.'@tenant.local');
            $adminPasswordHash = Hash::make($dto->adminPassword ?? 'password123');

            $centralUser = User::on('central')->where('email', $adminEmail)->first();
            if (! $centralUser) {
                $centralUser = User::on('central')->create([
                    'name' => $adminName,
                    'email' => $adminEmail,
                    'password' => $adminPasswordHash,
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ]);
            }
        }

        // 3. Database & Credential Configuration
        $dbPrefix = config('tenancy.database.prefix', 'tenant');
        $dbName = $dto->useCustomDb && ! empty($dto->dbName)
            ? (string) $dto->dbName
            : ($dbPrefix.$dto->id);

        $adminData = [
            'admin_name' => $adminName,
            'admin_email' => $adminEmail,
            'admin_password' => $adminPasswordHash,
        ];

        $tenantData = [
            'id' => $dto->id,
            'user_id' => $centralUser->id,
            'partner_id' => $dto->partnerId,
            'partner_package_id' => $dto->partnerPackageId,
            'admin_name' => $adminName,
            'admin_email' => $adminEmail,
            'admin_password' => $adminPasswordHash,
            'contact_email' => $dto->contactEmail ?? $adminEmail,
            'contact_phone' => $dto->contactPhone,
            'is_active' => $dto->isActive,
            'is_suspended' => $dto->isSuspended,
            'suspension_reason' => $dto->suspensionReason,
            'notes' => $dto->notes,
        ];

        // Storage allocation configuration
        if (! empty($dto->storageDestinationId)) {
            $destination = BackupDestination::on('central')
                ->where('is_active', true)
                ->find($dto->storageDestinationId);

            if ($destination) {
                $tenantData['storage_destination_id'] = $destination->id;
                $tenantData['storage_driver'] = in_array($destination->driver, ['r2', 's3'], true)
                    ? $destination->driver
                    : 'local';
            } else {
                $tenantData['storage_driver'] = 'local';
                $tenantData['storage_destination_id'] = null;
            }
        } else {
            $tenantData['storage_driver'] = 'local';
            $tenantData['storage_destination_id'] = null;
        }

        // 4. Plan & Resource limits configuration
        $selectedPlan = null;
        if (! empty($dto->plan)) {
            $selectedPlan = Plan::on('central')->where('slug', $dto->plan)->first();
            if ($selectedPlan) {
                $tenantData['plan'] = $selectedPlan->slug;

                $tenantData['trial_ends_at'] = ! empty($dto->trialEndsAt)
                    ? $dto->trialEndsAt
                    : ($selectedPlan->trial_days > 0 ? now()->addDays($selectedPlan->trial_days) : null);

                $tenantData['subscription_ends_at'] = ! empty($dto->subscriptionEndsAt)
                    ? $dto->subscriptionEndsAt
                    : ($selectedPlan->billing_period === 'yearly' ? now()->addYear() : now()->addMonth());

                $tenantData['resource_limits'] = $dto->resourceLimits ?? [
                    'user_limit' => $selectedPlan->max_users,
                    'product_limit' => $selectedPlan->max_products,
                    'outlet_limit' => $selectedPlan->max_warehouses,
                    'warehouse_limit' => $selectedPlan->max_warehouses,
                    'order_limit' => $selectedPlan->max_orders_per_month,
                    'storage_limit' => $selectedPlan->storage_limit_mb,
                ];
            }
        } elseif (! empty($dto->resourceLimits)) {
            $tenantData['resource_limits'] = $dto->resourceLimits;
        }

        // 5. Dedicated DB Attributes
        if ($dto->useCustomDb && ! empty($dto->dbHost)) {
            $defaultPassword = (string) (config('database.connections.tenant_template.password') ?? env('DB_PASSWORD', ''));
            $customPassword = ! empty($dto->dbPassword)
                ? (string) $dto->dbPassword
                : ((in_array($dto->dbHost, ['127.0.0.1', 'localhost', config('database.connections.tenant_template.host')]) && ! empty($defaultPassword)) ? $defaultPassword : '');

            $tenantData['use_custom_db'] = true;
            $tenantData['tenancy_db_host'] = (string) $dto->dbHost;
            $tenantData['tenancy_db_port'] = (int) ($dto->dbPort ?? 5432);
            $tenantData['tenancy_db_name'] = (string) $dbName;
            $tenantData['tenancy_db_username'] = (string) ($dto->dbUsername ?? 'postgres');
            $tenantData['tenancy_db_password'] = $customPassword;
        }

        // 6. Dedicated Server Attributes
        if ($dto->useDedicatedServer) {
            $tenantData['use_dedicated_server'] = true;
            $tenantData['server_deployment_mode'] = $dto->serverDeploymentMode ?? 'remote_ssh';
            $tenantData['ssh_host'] = $dto->sshHost;
            $tenantData['ssh_port'] = $dto->sshPort ?? 22;
            $tenantData['ssh_username'] = $dto->sshUsername ?? 'root';

            $sshAuthType = $dto->sshAuthType ?? 'key';
            $sshCredential = $dto->sshCredential;

            // When password is provided for remote SSH, automatically obtain/reuse SSH Key and inject it
            if ($tenantData['server_deployment_mode'] === 'remote_ssh' && $sshAuthType === 'password' && ! empty($sshCredential)) {
                try {
                    $keyManager = app(SshKeyManagerService::class);
                    $keyData = $keyManager->getOrCreateKeyForUser((string) $tenantData['ssh_username']);

                    if (! empty($tenantData['ssh_host'])) {
                        $keyManager->injectPublicKeyToRemote(
                            (string) $tenantData['ssh_host'],
                            (int) $tenantData['ssh_port'],
                            (string) $tenantData['ssh_username'],
                            (string) $sshCredential,
                            $keyData['public_key']
                        );
                    }

                    // Upgrade authentication type to key for persistent resilience
                    $sshAuthType = 'key';
                    $sshCredential = $keyData['private_key'];
                } catch (Throwable $e) {
                    Log::warning("Dedicated server auto-key injection error for tenant '{$dto->id}': {$e->getMessage()}");
                }
            }

            $tenantData['ssh_auth_type'] = $sshAuthType;
            $tenantData['ssh_credential'] = ! empty($sshCredential) ? Crypt::encryptString((string) $sshCredential) : null;
            $tenantData['remote_app_path'] = $dto->remoteAppPath;

            $pooledRepo = null;
            if (! empty($dto->gitRepositoryId) && Schema::connection('central')->hasTable('tenant_git_repositories')) {
                $pooledRepo = TenantGitRepository::on('central')->find($dto->gitRepositoryId);
                if ($pooledRepo) {
                    $tenantData['git_repository_url'] = $pooledRepo->repository_url;
                    $tenantData['git_branch'] = (string) ($dto->gitBranch ?: ($pooledRepo->branch ?: 'main'));
                    $tenantData['git_deploy_key_public'] = $pooledRepo->deploy_key_public;
                    $tenantData['git_deploy_key_private'] = $pooledRepo->deploy_key_private;
                }
            }

            if (! $pooledRepo) {
                $tenantData['git_repository_url'] = $dto->gitRepositoryUrl;
                $tenantData['git_branch'] = (string) ($dto->gitBranch ?: 'main');
            }

            $tenantData['auto_configure_vhost'] = $dto->autoConfigureVhost;
            $tenantData['server_status'] = 'provisioning';
        } else {
            $pooledRepo = null;
        }

        // 7. Tenant & Domain Creation with rollback safety
        try {
            $creationResult = $this->transaction(function () use ($tenantData, $selectedPlan, $dto, $invoice, $dbName, $adminEmail, $pooledRepo) {
                $tenant = Tenant::on('central')->create($tenantData);

                // Update or create repository in central catalog
                if ($dto->useDedicatedServer) {
                    if ($pooledRepo) {
                        $pooledRepo->update([
                            'tenant_id' => $tenant->id,
                            'status' => 'assigned',
                            'branch' => $tenantData['git_branch'] ?? 'main',
                        ]);
                    } elseif (! empty($tenantData['git_repository_url']) && Schema::connection('central')->hasTable('tenant_git_repositories')) {
                        TenantGitRepository::on('central')->updateOrCreate(
                            ['tenant_id' => $tenant->id],
                            [
                                'name' => "{$tenant->id} Dedicated Repo",
                                'repository_url' => $tenantData['git_repository_url'],
                                'branch' => $tenantData['git_branch'] ?? 'main',
                                'status' => 'assigned',
                            ]
                        );
                    }
                }

                // Create Central Subscription
                if ($selectedPlan || $dto->partnerPackageId) {
                    Subscription::on('central')->create([
                        'tenant_id' => $tenant->id,
                        'plan_id' => $selectedPlan?->id,
                        'partner_id' => $dto->partnerId,
                        'partner_package_id' => $dto->partnerPackageId,
                        'status' => Subscription::STATUS_ACTIVE,
                        'starts_at' => now(),
                        'trial_ends_at' => $tenant->trial_ends_at,
                        'ends_at' => $tenant->subscription_ends_at,
                        'billing_period' => $selectedPlan->billing_period ?? 'monthly',
                        'amount' => $selectedPlan->price ?? 0.00,
                        'currency' => 'BDT',
                        'auto_renew' => true,
                        'entitlement_snapshot' => $dto->entitlementSnapshot,
                    ]);
                }

                // Create domain
                $tenant->domains()->create([
                    'domain' => $dto->domain,
                ]);

                // Link invoice to tenant
                if ($invoice) {
                    $invoice->tenant_id = $tenant->id;
                    $invoice->save();
                }

                // Provision initial SMS credits from plan if configured
                $initialSmsCredits = (int) ($selectedPlan?->default_sms_credits ?? 0);
                if ($initialSmsCredits > 0) {
                    try {
                        app(RechargeTenantSmsAction::class)->run(
                            tenantId: (string) $tenant->id,
                            credits: $initialSmsCredits,
                            amount: 0.0,
                            paymentMethod: 'plan_signup_bonus',
                            referenceId: 'plan_'.$selectedPlan->id,
                            description: "Welcome bonus: {$initialSmsCredits} free SMS credits from plan '{$selectedPlan->name}'",
                        );
                    } catch (Throwable $smsEx) {
                        Log::warning('CreateTenantAction: Could not credit initial SMS balance: '.$smsEx->getMessage(), [
                            'tenant_id' => $tenant->id,
                            'plan' => $selectedPlan->name,
                        ]);
                    }
                }

                Log::info('CreateTenantAction: Tenant provisioning completed successfully', [
                    'tenant_id' => $tenant->id,
                    'domain' => $dto->domain,
                    'admin_email' => $adminEmail,
                ]);

                return [
                    'status' => 'created',
                    'tenant' => $tenant,
                    'invoice' => $invoice,
                    'db_name' => $dbName,
                    'domain' => $dto->domain,
                    'admin_email' => $adminEmail,
                ];
            });

            // 8. Dedicated Server Deployment Automation (post-transaction)
            if ($dto->useDedicatedServer && ! empty($creationResult['tenant'])) {
                /** @var Tenant $createdTenant */
                $createdTenant = $creationResult['tenant'];

                // In web HTTP requests, dedicated server SSH provisioning takes minutes and will timeout.
                // We run synchronously only in CLI / testing environments when explicitly requested.
                $isCli = app()->runningInConsole() && ! app()->runningUnitTests();

                if ($dto->deployImmediately && $isCli) {
                    try {
                        /** @var DeployTenantDedicatedServerAction $deployAction */
                        $deployAction = app(DeployTenantDedicatedServerAction::class);
                        $deployResult = $deployAction->run((string) $createdTenant->id);
                        Log::info("Immediate dedicated server provisioning for tenant '{$createdTenant->id}': ".($deployResult['message'] ?? ''));
                        $creationResult['server_deploy_result'] = $deployResult;
                    } catch (Throwable $deployEx) {
                        Log::error("Immediate dedicated server provisioning failed for tenant '{$createdTenant->id}': ".$deployEx->getMessage());
                        $createdTenant->update([
                            'server_status' => 'failed',
                            'server_error_log' => $deployEx->getMessage(),
                        ]);
                    }
                } else {
                    ProvisionDedicatedServerJob::dispatch((string) $createdTenant->id);

                    // Also spawn background CLI process for environments without persistent queue workers
                    if (! app()->environment('testing')) {
                        try {
                            $artisanPath = base_path('artisan');
                            $escapedId = escapeshellarg((string) $createdTenant->id);
                            if (DIRECTORY_SEPARATOR === '\\') {
                                @pclose(@popen("start /B php {$artisanPath} tenants:provision-dedicated {$escapedId} > NUL 2>&1", 'r'));
                            } else {
                                @exec("nohup php {$artisanPath} tenants:provision-dedicated {$escapedId} > /dev/null 2>&1 &");
                            }
                        } catch (Throwable $procEx) {
                            Log::warning("Could not spawn background process for tenant provisioning: {$procEx->getMessage()}");
                        }
                    }

                    $creationResult['server_deploy_result'] = [
                        'success' => true,
                        'message' => "Dedicated server provisioning initiated in the background for tenant '{$createdTenant->id}'.",
                    ];
                }
            }

            return $creationResult;
        } catch (Throwable $e) {
            // Clean up partially created tenant only if it wasn't a duplicate key conflict with an existing record
            $isDuplicateKey = str_contains($e->getMessage(), 'unique constraint')
                || str_contains($e->getMessage(), 'Duplicate entry')
                || str_contains($e->getMessage(), '23505');

            if (! $isDuplicateKey) {
                $createdTenant = Tenant::on('central')->find($dto->id);
                if ($createdTenant) {
                    try {
                        $createdTenant->domains()->delete();
                        $createdTenant->delete();
                    } catch (Throwable $cleanupError) {
                        Log::warning('CreateTenantAction: Cleanup after failed creation encountered error: '.$cleanupError->getMessage());
                    }
                }
            } else {
                Log::warning("CreateTenantAction: Duplicate key collision detected for tenant '{$dto->id}'. Skipping destructive cleanup.");
            }

            Log::error('CreateTenantAction: Failed to create tenant: '.$e->getMessage(), [
                'exception' => $e,
                'class' => get_class($e),
                'file' => $e->getFile().':'.$e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw ValidationException::withMessages([
                'error' => 'Failed to create tenant: '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine(),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'plan' => ['nullable', 'string', 'max:50'],
            'admin_name' => ['nullable', 'string', 'max:255'],
            'admin_email' => ['nullable', 'email', 'max:255'],
            'admin_password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
            'trial_ends_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
        ];
    }

    public function htmlResponse($result = null)
    {
        if (is_array($result) && ($result['status'] ?? '') === 'invoice_required') {
            return redirect()
                ->route('super-admin.invoices.show', $result['invoice']->id)
                ->with('info', 'Please complete payment to proceed with tenant creation.');
        }

        $tenantId = is_array($result) ? ($result['tenant']->id ?? 'new') : ($result->id ?? 'new');

        return redirect()
            ->route('super-admin.tenants')
            ->with('success', "Tenant '{$tenantId}' created successfully.");
    }

    public function jsonResponse($result = null, $status = 201)
    {
        return response()->json([
            'message' => 'Tenant provisioning completed successfully.',
            'data' => $result,
        ], $status);
    }
}
