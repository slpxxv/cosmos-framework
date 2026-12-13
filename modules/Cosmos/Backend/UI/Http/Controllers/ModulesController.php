<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Http\Controllers;

use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Framework\View\Result\Page;

final class ModulesController
{
    public function __invoke(): Page
    {
        return AdminPage::make('admin_modules_index', __('Modules'), 'Cosmos_Backend::modules');
    }
}
