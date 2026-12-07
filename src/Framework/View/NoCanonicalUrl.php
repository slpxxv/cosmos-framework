<?php

declare(strict_types=1);

namespace Cosmos\Framework\View;

use Illuminate\Http\Request;

final class NoCanonicalUrl implements CanonicalUrl
{
    public function for(Request $request): ?string
    {
        return null;
    }
}
