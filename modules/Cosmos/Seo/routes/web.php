<?php

use Cosmos\Seo\UI\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware('web')->controller(SeoController::class)->group(function (): void {
    Route::get('robots.txt', 'robots')->name('seo.robots');
    Route::get('sitemap.xml', 'sitemap')->name('seo.sitemap');
    Route::get('sitemap-{file}.xml', 'sitemap')->whereNumber('file');
});
