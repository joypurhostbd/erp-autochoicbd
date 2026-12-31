<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Providers;

use App\Events\OutboxEventDispatched;
use App\Modules\Identity\Models\ApiKey;
use App\Modules\Integrations\Actions\ConnectAccountingSyncAction;
use App\Modules\Integrations\Actions\CreateWebhookAction;
use App\Modules\Integrations\Actions\DeleteWebhookAction;
use App\Modules\Integrations\Actions\DisconnectAccountingSyncAction;
use App\Modules\Integrations\Actions\GenerateApiKeyAction;
use App\Modules\Integrations\Actions\ListAccountingSyncConfigsAction;
use App\Modules\Integrations\Actions\ListPaymentGatewaysAction;
use App\Modules\Integrations\Actions\ListWebhooksAction;
use App\Modules\Integrations\Actions\RevokeApiKeyAction;
use App\Modules\Integrations\Actions\RotateWebhookSecretAction;
use App\Modules\Integrations\Actions\SavePaymentGatewayAction;
use App\Modules\Integrations\Actions\SaveWooCommerceConfigAction;
use App\Modules\Integrations\Actions\SyncWooCommerceOrdersAction;
use App\Modules\Integrations\Actions\SyncWooCommerceProductsAction;
use App\Modules\Integrations\Actions\UpdateWebhookAction;
use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Listeners\DispatchOutgoingWebhookListener;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Policies\ApiKeyPolicy;
use App\Modules\Integrations\Policies\WebhookPolicy;
use App\Modules\Integrations\Repositories\IntegrationsRepository;
use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Integrations\Services\OutgoingWebhookDispatchService;
use App\Modules\Integrations\Services\SmsService;
use App\Modules\Integrations\Services\WhatsAppService;
use App\Ship\Services\SsrfProtectionService;
use App\Ship\Services\WebhookSignatureService;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class IntegrationsServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    public function register(): void
    {
        $this->app->bind(IntegrationsRepositoryInterface::class, IntegrationsRepository::class);

        $this->app->singleton(SsrfProtectionService::class);
        $this->app->singleton(WebhookSignatureService::class);
        $this->app->singleton(OutgoingWebhookDispatchService::class);
        $this->app->singleton(SmsService::class);
        $this->app->singleton(WhatsAppService::class);
        $this->app->singleton(CustomerNotificationService::class);

        $this->app->singleton(SaveWooCommerceConfigAction::class);
        $this->app->singleton(SyncWooCommerceProductsAction::class);
        $this->app->singleton(SyncWooCommerceOrdersAction::class);

        $this->app->singleton(ListPaymentGatewaysAction::class);
        $this->app->singleton(SavePaymentGatewayAction::class);

        $this->app->singleton(GenerateApiKeyAction::class);
        $this->app->singleton(RevokeApiKeyAction::class);

        $this->app->singleton(ConnectAccountingSyncAction::class);
        $this->app->singleton(DisconnectAccountingSyncAction::class);
        $this->app->singleton(ListAccountingSyncConfigsAction::class);

        $this->app->singleton(ListWebhooksAction::class);
        $this->app->singleton(CreateWebhookAction::class);
        $this->app->singleton(UpdateWebhookAction::class);
        $this->app->singleton(RotateWebhookSecretAction::class);
        $this->app->singleton(DeleteWebhookAction::class);
    }

    public function boot(): void
    {
        Gate::policy(Webhook::class, WebhookPolicy::class);
        Gate::policy(ApiKey::class, ApiKeyPolicy::class);

        Event::listen(
            OutboxEventDispatched::class,
            DispatchOutgoingWebhookListener::class,
        );

        $this->loadModularRoutes();
    }
}
