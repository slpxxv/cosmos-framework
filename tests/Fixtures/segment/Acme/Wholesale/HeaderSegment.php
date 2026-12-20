<?php

declare(strict_types=1);

namespace Acme\Wholesale;

use Cosmos\Framework\Segment\SegmentProvider;
use Illuminate\Http\Request;

final class HeaderSegment implements SegmentProvider
{
    public function code(): string
    {
        return 'wholesale';
    }

    public function value(Request $request): string
    {
        return $request->headers->has('X-Wholesale') ? '1' : '';
    }
}
