<?php

use Cosmos\Email\UI\Http\Controllers\EmailTemplatesController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Email::templates')->prefix('email-templates')->as('email-templates.')
    ->controller(EmailTemplatesController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('{code}', 'edit')->name('edit');
        Route::put('{code}', 'update')->name('update');
        Route::delete('{code}', 'destroy')->name('destroy');
        Route::post('{code}/test', 'test')->middleware('throttle:10,1')->name('test');
    });
