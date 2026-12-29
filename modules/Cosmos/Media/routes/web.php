<?php

use Cosmos\Media\UI\Http\Controllers\VariantController;
use Illuminate\Support\Facades\Route;

// Images only: no session and no cookies.
Route::get('media-variant/{media}/{width}', VariantController::class)
    ->whereNumber(['media', 'width'])
    ->withoutMiddleware('web')
    ->name('cosmos.media.variant');
