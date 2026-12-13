<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block\Dashboard;

use Cosmos\Framework\View\Element\Template;
use Illuminate\Foundation\Application;

final class SystemInfo extends Template
{
    /** @return array<string, string> */
    public function getRows(): array
    {
        return [
            __('PHP') => PHP_VERSION,
            __('Framework') => 'Laravel '.Application::VERSION,
            __('Database') => (string) config('database.default'),
            __('Cache store') => (string) config('cache.default'),
            __('Queue') => (string) config('queue.default'),
            __('Timezone') => date_default_timezone_get(),
            __('Locale') => app()->getLocale(),
        ];
    }
}
