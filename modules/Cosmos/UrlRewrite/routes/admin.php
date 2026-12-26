<?php

use Cosmos\UrlRewrite\UI\Http\Controllers\UrlRewritesController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_UrlRewrite::rewrites')->group(function (): void {
    Route::resource('url-rewrites', UrlRewritesController::class)->except('show')->parameters(['url-rewrites' => 'rewrite']);
});
