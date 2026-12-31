<?php

declare(strict_types=1);

use App\Modules\Integrations\Actions\ConnectAccountingSyncAction;
use App\Modules\Integrations\Actions\DisconnectAccountingSyncAction;
use App\Modules\Integrations\Actions\ListAccountingSyncConfigsAction;
use App\Modules\Integrations\Actions\ListPaymentGatewaysAction;
use App\Modules\Integrations\Actions\SavePaymentGatewayAction;
use App\Modules\Integrations\Actions\SaveWooCommerceConfigAction;
use App\Modules\Integrations\Actions\SyncWooCommerceOrdersAction;
use App\Modules\Integrations\Actions\SyncWooCommerceProductsAction;
use App\Modules\Integrations\UI\API\Controllers\ApiKeyController;
use App\Modules\Integrations\UI\API\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/integrations/woocommerce/save', SaveWooCommerceConfigAction::class);
    Route::post('/integrations/woocommerce/sync-products', SyncWooCommerceProductsAction::class);
    Route::post('/integrations/woocommerce/sync-orders', SyncWooCommerceOrdersAction::class);

    Route::get('/integrations/gateways', ListPaymentGatewaysAction::class);
    Route::post('/integrations/gateways/save', SavePaymentGatewayAction::class);

    Route::get('/integrations/apikeys', [ApiKeyController::class, 'index']);
    Route::post('/integrations/apikeys/generate', [ApiKeyController::class, 'store']);
    Route::delete('/integrations/apikeys/{apiKey}', [ApiKeyController::class, 'destroy']);

    Route::get('/integrations/accounting', ListAccountingSyncConfigsAction::class);
    Route::post('/integrations/accounting/connect', ConnectAccountingSyncAction::class);
    Route::delete('/integrations/accounting/{config}', DisconnectAccountingSyncAction::class);

    Route::get('/integrations/webhooks', [WebhookController::class, 'index']);
    Route::post('/integrations/webhooks', [WebhookController::class, 'store']);
    Route::put('/integrations/webhooks/{webhook}', [WebhookController::class, 'update']);
    Route::post('/integrations/webhooks/{webhook}/rotate-secret', [WebhookController::class, 'rotateSecret']);
    Route::delete('/integrations/webhooks/{webhook}', [WebhookController::class, 'destroy']);
});
