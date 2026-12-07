<?php

declare(strict_types=1);

namespace Cosmos\Framework\View;

use Illuminate\Http\Request;

interface CanonicalUrl
{
    public function for(Request $request): ?string;
}
