<?php

declare(strict_types=1);

namespace Cosmos\Framework\Segment;

use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;

final class SegmentContext
{
    public function __construct(
        private readonly Container $container,
        private readonly ModuleRegistry $modules,
    ) {}

    /** @return array<string, string> */
    public function all(?Request $request = null): array
    {
        $request ??= $this->container->make('request');
        $segments = [];

        foreach ($this->modules->collect('segments.php') as $providers) {
            foreach ($providers as $class) {
                $provider = $this->container->make($class);
                $value = $provider->value($request);
                if ($value !== '') {
                    $segments[$provider->code()] = $value;
                }
            }
        }
        ksort($segments);

        return $segments;
    }

    /** @param array<string, list<string>|string> $conditions */
    public function matches(array $conditions): bool
    {
        $segments = $this->all();

        foreach ($conditions as $code => $allowed) {
            if (! in_array($segments[$code] ?? '', array_map('strval', (array) $allowed), true)) {
                return false;
            }
        }

        return true;
    }
}
