<?php

declare(strict_types=1);

namespace Cosmos\Framework\Module;

use Composer\InstalledVersions;

final class ComposerModules
{
    /** @return list<string> */
    public static function paths(): array
    {
        $paths = [];
        foreach (InstalledVersions::getInstalledPackagesByType('cosmos-module') as $package) {
            $path = InstalledVersions::getInstallPath($package);
            if ($path !== null && is_file($path.'/module.json')) {
                $paths[realpath($path)] = realpath($path);
            }
        }

        return array_values($paths);
    }
}
