<?php

use Cosmos\Media\UI\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Media::library')->group(function (): void {
    Route::resource('media', MediaController::class)->only(['index', 'store', 'edit', 'update', 'destroy'])->parameters(['media' => 'media']);
});
