<?php

use Cosmos\Framework\View\Result\Page;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Page::make('home_index_index')->cacheable())->name('home');
