<?php

declare(strict_types=1);

namespace App\Modules\Partner\Providers;

use App\Modules\Partner\Actions\ActivatePartnerTenantAction;
use App\Modules\Partner\Actions\AdjustWalletBalanceAction;
use App\Modules\Partner\Actions\AuthenticatePartnerStaffAction;
use App\Modules\Partner\Actions\ChangePartnerTenantPackageAction;
use App\Modules\Partner\Actions\CreatePartnerCommercialTierAction;
use App\Modules\Partner\Actions\CreatePartnerPackageAction;
use App\Modules\Partner\Actions\CreatePartnerStaffAction;
use App\Modules\Partner\Actions\CreatePartnerSupportSessionAction;
use App\Modules\Partner\Actions\DebitWholesaleRenewalAction;
use App\Modules\Partner\Actions\DeletePartnerCommercialTierAction;
use App\Modules\Partner\Actions\DeletePartnerDomainAction;
use App\Modules\Partner\Actions\DeletePartnerPackageAction;
use App\Modules\Partner\Actions\DeletePartnerStaffAction;
use App\Modules\Partner\Actions\DepositWalletAction;
use App\Modules\Partner\Actions\GetPartnerTenantAction;
use App\Modules\Partner\Actions\GetPartnerWholesaleCatalogAction;
use App\Modules\Partner\Actions\HandlePartnerSuspensionCascadeAction;
use App\Modules\Partner\Actions\ListPartnerPackagesAction;
use App\Modules\Partner\Actions\ListPartnerStaffAction;
use App\Modules\Partner\Actions\ListPartnerSupportSessionsAction;
use App\Modules\Partner\Actions\ListPartnerTenantsAction;
use App\Modules\Partner\Actions\ListWalletTransactionsAction;
use App\Modules\Partner\Actions\ProvisionPartnerTenantAction;
use App\Modules\Partner\Actions\ReconcilePartnerWalletAction;
use App\Modules\Partner\Actions\RegisterPartnerDomainAction;
use App\Modules\Partner\Actions\ReleaseWholesaleReservationAction;
use App\Modules\Partner\Actions\ReserveWholesaleBalanceAction;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Actions\RevokePartnerSupportSessionAction;
use App\Modules\Partner\Actions\SetPrimaryPartnerDomainAction;
use App\Modules\Partner\Actions\SuspendPartnerTenantAction;
use App\Modules\Partner\Actions\SyncTenantEntitlementsAction;
use App\Modules\Partner\Actions\UpdatePartnerBrandingAction;
use App\Modules\Partner\Actions\UpdatePartnerCommercialTierAction;
use App\Modules\Partner\Actions\UpdatePartnerPackageAction;
use App\Modules\Partner\Actions\UpdatePartnerStaffAction;
use App\Modules\Partner\Actions\UpdatePartnerTierAction;
use App\Modules\Partner\Actions\VerifyPartnerDomainDnsAction;
use App\Modules\Partner\Commands\AggregatePartnerTelemetryCommand;
use App\Modules\Partner\Commands\ProcessWholesaleRenewalsCommand;
use App\Modules\Partner\Contracts\PartnerRepositoryInterface;
use App\Modules\Partner\Middleware\EnsurePartnerActive;
use App\Modules\Partner\Middleware\EnsureSupportSessionScope;
use App\Modules\Partner\Middleware\IdentifyPartnerContext;
use App\Modules\Partner\Middleware\RequirePartnerRole;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Policies\PartnerContractPolicy;
use App\Modules\Partner\Policies\PartnerPackagePolicy;
use App\Modules\Partner\Policies\PartnerPolicy;
use App\Modules\Partner\Policies\PartnerUserPolicy;
use App\Modules\Partner\Repositories\PartnerRepository;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\Partner\Services\WholesaleBoundaryValidator;
use App\Modules\Partner\Services\WholesaleCatalogService;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Routing\Router;

class PartnerServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    /**
     * Policy mappings for Partner central models.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Partner::class => PartnerPolicy::class,
        PartnerUser::class => PartnerUserPolicy::class,
        PartnerPackage::class => PartnerPackagePolicy::class,
        PartnerContract::class => PartnerContractPolicy::class,
    ];

    public function register(): void
    {
        // Singleton Partner context
        $this->app->singleton(PartnerContext::class);

        // Repository binding
        $this->app->bind(PartnerRepositoryInterface::class, PartnerRepository::class);

        // Staff management actions
        $this->app->singleton(CreatePartnerStaffAction::class);
        $this->app->singleton(UpdatePartnerStaffAction::class);
        $this->app->singleton(DeletePartnerStaffAction::class);
        $this->app->singleton(ListPartnerStaffAction::class);
        $this->app->singleton(AuthenticatePartnerStaffAction::class);

        // Wholesale catalog & package engine
        $this->app->singleton(WholesaleBoundaryValidator::class);
        $this->app->singleton(WholesaleCatalogService::class);
        $this->app->singleton(CreatePartnerPackageAction::class);
        $this->app->singleton(UpdatePartnerPackageAction::class);
        $this->app->singleton(DeletePartnerPackageAction::class);
        $this->app->singleton(ListPartnerPackagesAction::class);
        $this->app->singleton(GetPartnerWholesaleCatalogAction::class);
        $this->app->singleton(SyncTenantEntitlementsAction::class);

        // Tenant provisioning & lifecycle actions
        $this->app->singleton(ProvisionPartnerTenantAction::class);
        $this->app->singleton(ListPartnerTenantsAction::class);
        $this->app->singleton(GetPartnerTenantAction::class);
        $this->app->singleton(SuspendPartnerTenantAction::class);
        $this->app->singleton(ActivatePartnerTenantAction::class);
        $this->app->singleton(ChangePartnerTenantPackageAction::class);
        $this->app->singleton(HandlePartnerSuspensionCascadeAction::class);

        // Wholesale wallet & ledger actions
        $this->app->singleton(DepositWalletAction::class);
        $this->app->singleton(ReserveWholesaleBalanceAction::class);
        $this->app->singleton(ReleaseWholesaleReservationAction::class);
        $this->app->singleton(DebitWholesaleRenewalAction::class);
        $this->app->singleton(AdjustWalletBalanceAction::class);
        $this->app->singleton(ListWalletTransactionsAction::class);
        $this->app->singleton(ReconcilePartnerWalletAction::class);

        // White-label branding & domain management actions
        $this->app->singleton(UpdatePartnerBrandingAction::class);
        $this->app->singleton(ResolveEffectiveBrandingAction::class);
        $this->app->singleton(RegisterPartnerDomainAction::class);
        $this->app->singleton(VerifyPartnerDomainDnsAction::class);
        $this->app->singleton(SetPrimaryPartnerDomainAction::class);
        $this->app->singleton(DeletePartnerDomainAction::class);

        // Support session & impersonation actions
        $this->app->singleton(CreatePartnerSupportSessionAction::class);
        $this->app->singleton(RevokePartnerSupportSessionAction::class);
        $this->app->singleton(ListPartnerSupportSessionsAction::class);

        // Telemetry & scaling service
        $this->app->singleton(PartnerTelemetryService::class);

        // Governance actions
        $this->app->singleton(UpdatePartnerTierAction::class);
        $this->app->singleton(CreatePartnerCommercialTierAction::class);
        $this->app->singleton(UpdatePartnerCommercialTierAction::class);
        $this->app->singleton(DeletePartnerCommercialTierAction::class);
    }

    public function boot(): void
    {
        $this->registerPolicies();

        // Register route middleware aliases
        /** @var Router $router */
        $router = $this->app['router'];
        $router->aliasMiddleware('partner.context', IdentifyPartnerContext::class);
        $router->aliasMiddleware('partner.active', EnsurePartnerActive::class);
        $router->aliasMiddleware('partner.role', RequirePartnerRole::class);
        $router->aliasMiddleware('partner.support.scope', EnsureSupportSessionScope::class);

        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                AggregatePartnerTelemetryCommand::class,
                ProcessWholesaleRenewalsCommand::class,
            ]);
        }

        $this->loadModularRoutes();
    }
}
