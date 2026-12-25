<?php

use Cosmos\Backend\Infrastructure\Http\AuthenticateAdmin;
use Cosmos\Backend\UI\Http\Controllers\AuthController;
use Cosmos\Backend\UI\Http\Controllers\CacheController;
use Cosmos\Backend\UI\Http\Controllers\DashboardController;
use Cosmos\Backend\UI\Http\Controllers\ModulesController;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware(AuthenticateAdmin::class)->group(function (): void {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
Route::get('dashboard', DashboardController::class)->middleware('acl:Cosmos_Backend::dashboard')->name('dashboard');

Route::middleware('acl:Cosmos_Backend::cache')->group(function (): void {
    Route::get('system/cache', [CacheController::class, 'index'])->name('cache.index');
    Route::post('system/cache/mass', [CacheController::class, 'mass'])->name('cache.mass');
    Route::post('system/cache/flush', [CacheController::class, 'flushAll'])->name('cache.flush');
});
Route::get('system/modules', ModulesController::class)->middleware('acl:Cosmos_Backend::modules')->name('modules.index');
