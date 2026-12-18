<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\UI\Http;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

interface UrlHandler
{
    public function handle(Request $request, int $entityId): Responsable|Response;
}
