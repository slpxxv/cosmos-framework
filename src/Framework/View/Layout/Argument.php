<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

final readonly class Argument
{
    public const string OBJECT = 'object';

    public const string URL = 'url';

    public const string CONFIG = 'config';

    public const string TRANSLATE = 'translate';

    /** @param array<string, string> $params */
    public function __construct(
        public string $type,
        public string $value,
        public array $params = [],
    ) {}
}
