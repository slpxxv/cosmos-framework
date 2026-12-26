<?php

use Cosmos\Config\UI\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Config::config')->group(function (): void {
    Route::get('config/{section?}', [SettingsController::class, 'edit'])->name('config.edit');
    Route::post('config/{section}', [SettingsController::class, 'save'])->name('config.save');
});
