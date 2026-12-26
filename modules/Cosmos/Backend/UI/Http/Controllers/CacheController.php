<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\View\Result\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final readonly class CacheController
{
    public function __construct(private CacheManager $cache, private Messages $messages) {}

    public function index(): Page
    {
        return AdminPage::make('admin_cache_index', __('Cache management'), 'Cosmos_Backend::cache');
    }

    public function mass(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:refresh,enable,disable'],
            'types' => ['required', 'array', 'min:1'],
            'types.*' => [Rule::in(array_keys($this->cache->types()))],
        ], ['types.required' => __('Select at least one cache type.')]);

        foreach ($data['types'] as $type) {
            // @phpstan-ignore match.unhandled (the validation above allows only these actions)
            match ($data['action']) {
                'refresh' => $this->cache->flush($type),
                'enable' => $this->cache->setEnabled($type, true),
                'disable' => $this->cache->setEnabled($type, false),
            };
        }

        $this->messages->success(trans_choice(
            '{1} :action: 1 cache type.|[2,*] :action: :count cache types.',
            count($data['types']),
            ['action' => ['refresh' => __('Refreshed'), 'enable' => __('Enabled'), 'disable' => __('Disabled')][$data['action']], 'count' => count($data['types'])],
        ));

        return redirect()->route('admin.cache.index');
    }

    public function flushAll(): RedirectResponse
    {
        $this->cache->flush();
        $this->messages->success(__('All Cosmos cache types were flushed.'));

        return redirect()->route('admin.cache.index');
    }
}
