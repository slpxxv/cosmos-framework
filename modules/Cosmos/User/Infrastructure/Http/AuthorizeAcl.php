<?php

declare(strict_types=1);

namespace Cosmos\User\Infrastructure\Http;

use Closure;
use Cosmos\Framework\Acl\Authorization;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class AuthorizeAcl
{
    public function __construct(private Authorization $authorization) {}

    public function handle(Request $request, Closure $next, string $resource): Response
    {
        abort_unless($this->authorization->isAllowed($resource), 403, __('You are not allowed to access this page.'));

        return $next($request);
    }
}
