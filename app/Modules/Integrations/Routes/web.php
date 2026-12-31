<?php

declare(strict_types=1);

use App\Modules\Integrations\Actions\ConnectAccountingSyncAction;
use App\Modules\Integrations\Actions\CreateWebhookAction;
use App\Modules\Integrations\Actions\DeleteWebhookAction;
use App\Modules\Integrations\Actions\DisconnectAccountingSyncAction;
use App\Modules\Integrations\Actions\GenerateApiKeyAction;
use App\Modules\Integrations\Actions\ListAccountingSyncConfigsAction;
use App\Modules\Integrations\Actions\ListPaymentGatewaysAction;
use App\Modules\Integrations\Actions\ListWebhooksAction;
use App\Modules\Integrations\Actions\RevokeApiKeyAction;
use App\Modules\Integrations\Actions\SavePaymentGatewayAction;
use App\Modules\Integrations\Actions\SaveWooCommerceConfigAction;
use App\Modules\Integrations\Actions\SyncWooCommerceOrdersAction;
use App\Modules\Integrations\Actions\SyncWooCommerceProductsAction;
use Illuminate\Support\Facades\Route;

Route::name('integrations.')->group(function () {
    Route::name('woocommerce.')->group(function () {
        Route::get('/integrations/woocommerce', fn () => view('integrations::woocommerce.index'))
            ->name('index')
            ->middleware('permission:integrations.woocommerce');

        Route::post('/integrations/woocommerce/save', SaveWooCommerceConfigAction::class)
            ->name('save')
            ->middleware('permission:integrations.woocommerce');

        Route::post('/integrations/woocommerce/sync-products', SyncWooCommerceProductsAction::class)
            ->name('syncProducts')
            ->middleware('permission:integrations.woocommerce');

        Route::post('/integrations/woocommerce/sync-orders', SyncWooCommerceOrdersAction::class)
            ->name('syncOrders')
            ->middleware('permission:integrations.woocommerce');
    });

    Route::name('gateways.')->group(function () {
        Route::get('/integrations/gateways', ListPaymentGatewaysAction::class)
            ->name('index')
            ->middleware('permission:integrations.gateways');

        Route::post('/integrations/gateways/save', SavePaymentGatewayAction::class)
            ->name('save')
            ->middleware('permission:integrations.gateways');
    });

    Route::name('apikeys.')->group(function () {
        Route::get('/integrations/apikeys', fn () => view('integrations::apikeys.index'))
            ->name('index')
            ->middleware('permission:integrations.apikeys');

        Route::post('/integrations/apikeys/generate', GenerateApiKeyAction::class)
            ->name('generate')
            ->middleware('permission:integrations.apikeys');

        Route::delete('/integrations/apikeys/{apiKey}', RevokeApiKeyAction::class)
            ->name('revoke')
            ->middleware('permission:integrations.apikeys');
    });

    Route::name('accounting.')->group(function () {
        Route::get('/integrations/accounting', ListAccountingSyncConfigsAction::class)
            ->name('index')
            ->middleware('permission:integrations.accounting');

        Route::post('/integrations/accounting/connect', ConnectAccountingSyncAction::class)
            ->name('connect')
            ->middleware('permission:integrations.accounting');

        Route::delete('/integrations/accounting/{config}', DisconnectAccountingSyncAction::class)
            ->name('disconnect')
            ->middleware('permission:integrations.accounting');
    });

    Route::name('webhooks.')->group(function () {
        Route::get('/integrations/webhooks', ListWebhooksAction::class)
            ->name('index')
            ->middleware('permission:integrations.webhooks');

        Route::post('/integrations/webhooks', CreateWebhookAction::class)
            ->name('store')
            ->middleware('permission:integrations.webhooks');

        Route::delete('/integrations/webhooks/{webhook}', DeleteWebhookAction::class)
            ->name('destroy')
            ->middleware('permission:integrations.webhooks');
    });
});
