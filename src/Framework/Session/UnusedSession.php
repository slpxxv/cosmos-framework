<?php

declare(strict_types=1);

namespace Cosmos\Framework\Session;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\Store;

/** Keeps the session of a visitor who has none and needs none from being stored. */
final readonly class UnusedSession
{
    public function __construct(private Application $app) {}

    /** @param string $content the page sent to the visitor */
    public function discard(Request $request, string $content): void
    {
        if (! $request->hasSession() || $request->cookies->has((string) config('session.cookie'))) {
            return;
        }

        /** @var Store $session */
        $session = $request->session();
        $data = array_diff_key($session->all(), array_flip(['_token', '_previous', '_flash']));
        $token = $session->token();

        if ($data !== []
            || array_filter((array) $session->get('_flash', [])) !== []
            // A form on the page needs the session that holds its token.
            || ($token !== null && str_contains($content, $token))
            || $session->getHandler() instanceof NullSessionHandler) {
            return;
        }

        $handler = $session->getHandler();
        $session->setHandler(new NullSessionHandler);
        $this->app->terminating(fn () => $session->setHandler($handler));
    }
}
