<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Http\Controllers;

use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Framework\View\Result\Page;

final class DashboardController
{
    public function __invoke(): Page
    {
        return AdminPage::make('admin_dashboard_index', __('Dashboard'), 'Cosmos_Backend::dashboard');
    }
}
