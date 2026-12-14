<?php

declare(strict_types=1);

namespace Cosmos\Config\Infrastructure\Provider;

use Cosmos\Framework\Config\ScopeConfig;
use Illuminate\Support\ServiceProvider;

final class ApplyLocaleSettings extends ServiceProvider
{
    public function boot(ScopeConfig $config): void
    {
        $locale = $config->getValue('general/locale/code');
        if (is_string($locale) && $locale !== '') {
            $this->app->setLocale($locale);
        }

        $timezone = $config->getValue('general/locale/timezone');
        if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        }
    }
}
