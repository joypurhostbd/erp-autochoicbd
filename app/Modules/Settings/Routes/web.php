<?php

declare(strict_types=1);

use App\Modules\Settings\Actions\CreateBackupAction;
use App\Modules\Settings\Actions\GetSystemStatusAction;
use App\Modules\Settings\Actions\RestoreBackupAction;
use App\Modules\Settings\Actions\ToggleMaintenanceModeAction;
use App\Modules\Settings\Actions\UpdateInvoiceSettingsAction;
use App\Modules\Settings\Actions\UpdateStoreProfileAction;
use Illuminate\Support\Facades\Route;

Route::name('settings.')->group(function () {
    Route::get('/settings/store', fn () => view('settings::store'))
        ->name('store')
        ->middleware('permission:settings.manage');

    Route::post('/settings/store', UpdateStoreProfileAction::class)
        ->name('store.update')
        ->middleware('permission:settings.manage');

    Route::get('/settings/invoice', fn () => view('settings::invoice'))
        ->name('invoice')
        ->middleware('permission:settings.manage');

    Route::post('/settings/invoice', UpdateInvoiceSettingsAction::class)
        ->name('invoice.update')
        ->middleware('permission:settings.manage');

    Route::get('/settings/backup', fn () => view('settings::backup'))
        ->name('backup')
        ->middleware('permission:settings.backup');

    Route::post('/settings/backup', CreateBackupAction::class)
        ->name('backup.create')
        ->middleware('permission:settings.backup');

    Route::post('/settings/backup/restore', RestoreBackupAction::class)
        ->name('backup.restore')
        ->middleware('permission:settings.backup');

    Route::get('/settings/system', GetSystemStatusAction::class)
        ->name('system')
        ->middleware('permission:settings.manage');

    Route::post('/settings/maintenance', ToggleMaintenanceModeAction::class)
        ->name('maintenance.toggle')
        ->middleware('permission:settings.manage');
});
