<?php

declare(strict_types=1);

namespace Cosmos\Framework\PageCache;

use Illuminate\Http\Request;

interface PrivateDataProvider
{
    /** @return array<string, scalar> */
    public function data(Request $request): array;
}
