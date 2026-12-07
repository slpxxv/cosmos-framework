<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Asset;

use Cosmos\Framework\View\DesignContext;

final class AssetRepository
{
    private ?string $version = null;

    public function __construct(
        private readonly DesignContext $design,
        private readonly string $staticPath,
        private readonly string $baseUrl = '/static',
    ) {}

    public function url(string $id): string
    {
        if (preg_match('#^(https?:)?//#', $id)) {
            return $id;
        }

        $theme = $this->design->theme()?->code ?? '_/_';
        $path = str_replace('::', '/', ltrim($id, '/'));
        $url = sprintf('%s/%s/%s/%s', rtrim($this->baseUrl, '/'), $this->design->area()->value, $theme, $path);

        $version = $this->version();

        return $version === '' ? $url : $url.'?v='.$version;
    }

    public function version(): string
    {
        if ($this->version === null) {
            $file = $this->staticPath.'/deployed_version.txt';
            $this->version = is_file($file) ? trim((string) file_get_contents($file)) : '';
        }

        return $this->version;
    }
}
