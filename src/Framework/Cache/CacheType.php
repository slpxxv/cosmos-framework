<?php

declare(strict_types=1);

namespace Cosmos\Framework\Cache;

final readonly class CacheType
{
    public function __construct(
        public string $code,
        public string $label,
        public string $description = '',
    ) {}
}
