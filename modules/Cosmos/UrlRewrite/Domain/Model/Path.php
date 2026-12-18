<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Domain\Model;

use Cosmos\UrlRewrite\Domain\Exception\InvalidUrlRewrite;

final class Path
{
    public static function normalize(string $path): string
    {
        $path = mb_strtolower(trim(trim($path), '/'));
        if ($path === '' || mb_strlen($path) > 191 || preg_match('#^[\p{L}\p{N}._~\-]+(/[\p{L}\p{N}._~\-]+)*$#u', $path) !== 1) {
            throw new InvalidUrlRewrite(sprintf('"%s" is not a valid URL path.', $path));
        }
        if (array_intersect(explode('/', $path), ['.', '..']) !== []) {
            throw new InvalidUrlRewrite('A URL path cannot contain "." or ".." segments.');
        }

        return $path;
    }
}
