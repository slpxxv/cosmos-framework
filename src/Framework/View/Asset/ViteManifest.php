<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Asset;

final class ViteManifest
{
    public function hash(): string
    {
        $file = public_path('build/manifest.json');

        return is_file($file) ? (string) hash_file('xxh128', $file) : '';
    }
}
