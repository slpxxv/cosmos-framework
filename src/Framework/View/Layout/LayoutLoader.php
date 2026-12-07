<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\Exception\ViewException;
use Cosmos\Framework\View\FileResolver;
use JsonException;

final class LayoutLoader
{
    public function __construct(
        private readonly FileResolver $files,
        private readonly DesignContext $design,
        private readonly CacheManager $cache,
    ) {}

    /** @param list<string> $handles */
    public function load(array $handles): MergedLayout
    {
        $key = implode('|', [
            $this->design->area()->value,
            $this->design->theme()?->code ?? '-',
            implode(',', $handles),
        ]);

        $data = $this->cache->remember('layout', 'handles:'.md5($key), function () use ($handles): array {
            $docs = [];
            $loaded = [];
            $pageLayout = null;
            foreach ($handles as $handle) {
                $this->collect($handle, 'layout', $docs, $loaded, $pageLayout);
            }

            $page = [];
            if ($pageLayout !== null) {
                $seen = [];
                $ignored = null;
                $this->collect($pageLayout, 'page_layout', $page, $seen, $ignored);
            }

            return ['layout' => $docs, 'page' => $page, 'pageLayout' => $pageLayout, 'handles' => array_keys($loaded)];
        });

        return new MergedLayout($data['layout'], $data['page'], $data['pageLayout'], $data['handles']);
    }

    /**
     * @param  list<array<string, mixed>>  $docs
     * @param  array<string, true>  $loaded
     */
    private function collect(string $handle, string $type, array &$docs, array &$loaded, ?string &$pageLayout): void
    {
        if (isset($loaded[$handle])) {
            return;
        }
        $loaded[$handle] = true;

        $files = $this->files->layoutFiles($handle, $type);
        if ($type === 'page_layout' && $files === []) {
            throw new ViewException(sprintf('Page layout "%s" not found.', $handle));
        }

        foreach ($files as $file) {
            $doc = $this->parse($file);
            foreach ($doc['update'] ?? [] as $update) {
                $this->collect((string) $update, $type, $docs, $loaded, $pageLayout);
            }
            if (isset($doc['layout'])) {
                $pageLayout = (string) $doc['layout'];
            }
            unset($doc['update'], $doc['$schema'], $doc['description'], $doc['layout']);
            $docs[] = $doc;
        }
    }

    /** @return array<string, mixed> */
    private function parse(string $file): array
    {
        try {
            $doc = json_decode((string) file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new ViewException(sprintf('Invalid JSON in layout %s: %s', $file, $e->getMessage()), previous: $e);
        }
        if (! is_array($doc) || array_is_list($doc) && $doc !== []) {
            throw new ViewException(sprintf('Layout %s must contain a JSON object.', $file));
        }
        LayoutSchema::validate($doc, $file);

        return $doc;
    }
}
