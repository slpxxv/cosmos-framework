<?php

use Cosmos\Translation\UI\Http\Controllers\TranslationsController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Translation::translations')->prefix('translations')->as('translations.')
    ->controller(TranslationsController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('{locale}/{phrase}', 'edit')->name('edit')->where('phrase', '[0-9a-f]{64}');
        Route::put('{locale}/{phrase}', 'update')->name('update')->where('phrase', '[0-9a-f]{64}');
        Route::delete('{locale}/{phrase}', 'destroy')->name('destroy')->where('phrase', '[0-9a-f]{64}');
    });
