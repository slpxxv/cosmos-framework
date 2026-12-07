<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Exception;

final class FileNotFound extends ViewException
{
    /** @param list<string> $searched */
    public static function for(string $kind, string $id, array $searched): self
    {
        return new self(sprintf("%s \"%s\" not found. Searched:\n  %s", $kind, $id, implode("\n  ", $searched)));
    }
}
