<?php

declare(strict_types=1);

use App\Modules\Settings\Actions\CreateBackupAction;
use App\Modules\Settings\Actions\GetSystemStatusAction;
use App\Modules\Settings\Actions\RestoreBackupAction;
use App\Modules\Settings\Actions\ToggleMaintenanceModeAction;
use App\Modules\Settings\Actions\UpdateInvoiceSettingsAction;
use App\Modules\Settings\Actions\UpdateStoreProfileAction;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/settings/system', GetSystemStatusAction::class);
    Route::post('/settings/store', UpdateStoreProfileAction::class);
    Route::post('/settings/invoice', UpdateInvoiceSettingsAction::class);
    Route::post('/settings/backup', CreateBackupAction::class);
    Route::post('/settings/backup/restore', RestoreBackupAction::class);
    Route::post('/settings/maintenance', ToggleMaintenanceModeAction::class);
});
