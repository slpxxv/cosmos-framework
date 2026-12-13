<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block\Dashboard;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class Overview extends Template
{
    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly ModuleRegistry $modules,
        private readonly CacheManager $cache,
    ) {
        parent::__construct($files, $engine);
    }

    /** @return list<array{label: string, value: string, hint: string, state: string}> */
    public function getFigures(): array
    {
        $types = $this->cache->types();
        $disabled = count(array_filter(array_keys($types), fn ($t) => ! $this->cache->isEnabled($t)));
        $invalidated = count(array_filter(array_keys($types), fn ($t) => $this->cache->isInvalidated($t)));

        return [
            [
                'label' => __('Modules'),
                'value' => (string) count($this->modules->enabled()),
                'hint' => __(':total installed', ['total' => count($this->modules->all())]),
                'state' => 'ok',
            ],
            [
                'label' => __('Cache types'),
                'value' => sprintf('%d/%d', count($types) - $disabled, count($types)),
                'hint' => $invalidated > 0 ? __(':count need refresh', ['count' => $invalidated]) : __('all up to date'),
                'state' => $invalidated > 0 || $disabled > 0 ? 'warn' : 'ok',
            ],
            [
                'label' => __('Environment'),
                'value' => (string) app()->environment(),
                'hint' => config('app.debug') ? __('debug mode on') : __('debug mode off'),
                'state' => config('app.debug') && app()->isProduction() ? 'warn' : 'ok',
            ],
        ];
    }
}
