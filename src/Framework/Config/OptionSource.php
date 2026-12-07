<?php

declare(strict_types=1);

namespace Cosmos\Framework\Config;

interface OptionSource
{
    /** @return array<string|int, string> */
    public function toOptions(): array;
}
