<?php

declare(strict_types=1);

namespace Acme\Home\UI\Http\Controllers;

use Cosmos\Framework\View\Result\Page;

final class HomeController
{
    public function __invoke(): Page
    {
        return Page::make('home_index_index')->cacheable();
    }
}
