<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Http;

use Closure;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class SetArea
{
    public function __construct(private DesignContext $design) {}

    public function handle(Request $request, Closure $next, string $area): Response
    {
        $this->design->setArea(Area::from($area));

        return $next($request);
    }
}
