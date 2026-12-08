<?php

declare(strict_types=1);

namespace Cosmos\Framework\Segment;

use Illuminate\Http\Request;

interface SegmentProvider
{
    public function code(): string;

    public function value(Request $request): string;
}
