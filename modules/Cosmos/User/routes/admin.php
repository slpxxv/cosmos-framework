<?php

use Cosmos\Backend\Infrastructure\Http\AuthenticateAdmin;
use Cosmos\User\UI\Http\Controllers\PasswordController;
use Cosmos\User\UI\Http\Controllers\RolesController;
use Cosmos\User\UI\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_User::users_manage')->group(function (): void {
    Route::resource('users', UsersController::class)->except('show')->parameters(['users' => 'user']);
});

Route::middleware('acl:Cosmos_User::roles_manage')->group(function (): void {
    Route::resource('roles', RolesController::class)->except('show')->parameters(['roles' => 'role']);
});

Route::withoutMiddleware(AuthenticateAdmin::class)->prefix('password')->as('password.')->controller(PasswordController::class)->group(function (): void {
    Route::get('forgot', 'request')->name('request');
    Route::post('forgot', 'email')->middleware('throttle:6,1')->name('email');
    Route::get('reset/{token}', 'edit')->name('reset');
    Route::post('reset', 'update')->middleware('throttle:6,1')->name('update');
});
