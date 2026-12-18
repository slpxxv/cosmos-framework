<?php

use Cosmos\UrlRewrite\UI\Http\Controllers\ResolveController;
use Illuminate\Support\Facades\Route;

Route::fallback(ResolveController::class)->name('url.resolve');
