<?php

use Cosmos\UrlRewrite\UI\Http\Controllers\ResolveController;
use Cosmos\UrlRewrite\UI\Http\Middleware\DiscardUnusedSession;
use Illuminate\Support\Facades\Route;

Route::fallback(ResolveController::class)->middleware(DiscardUnusedSession::class)->name('url.resolve');
