<?php

declare(strict_types=1);

namespace Cosmos\Framework\Error;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\Session\UnusedSession;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\PageRenderer;
use Cosmos\Framework\View\TemplateEngine;
use Cosmos\Framework\View\Theme\ThemeRegistry;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * The standalone page of an HTTP error: no layout, assets, database or cache is needed to show it.
 * Templates and styles come from the theme of the area, or from the framework when the theme fails.
 */
final readonly class ErrorPage
{
    /** Request attribute holding what was rendered, read by ErrorPageResponse. */
    public const string ATTRIBUTE = 'cosmos.error_page';

    public const string ROBOTS = 'noindex, nofollow';

    public function __construct(private Container $container) {}

    public function render(int $status, ?Throwable $exception = null): string
    {
        $request = $this->container->make('request');
        $area = $this->area($request);
        [$title, $message] = $this->texts($status);
        $variables = [
            'status' => $status,
            'title' => $title,
            'message' => $message,
            'actions' => $this->actions($status, $area, $request),
            'area' => $area->value,
            'exception' => $exception,
        ];
        $documentTitle = $this->documentTitle($title);

        try {
            [$content, $html] = $this->themed($area, $status, $variables, $documentTitle);
        } catch (Throwable $e) {
            if (config('app.debug')) {
                throw $e;
            }
            report($e);
            [$content, $html] = $this->plain($area, $variables, $documentTitle);
        }

        $request->attributes->set(self::ATTRIBUTE, ['status' => $status, 'title' => $documentTitle, 'content' => $content]);
        $this->container->make(UnusedSession::class)->discard($request, $html);

        return $html;
    }

    private function area(Request $request): Area
    {
        $admin = trim((string) config('cosmos.admin_path'), '/');

        return $admin !== '' && $request->is($admin, $admin.'/*') ? Area::Admin : Area::Frontend;
    }

    /** @return array{0: string, 1: string} */
    private function texts(int $status): array
    {
        return match ($status) {
            403 => [__('Access denied'), __('You do not have permission to view this page.')],
            404 => [__('Page not found'), __('The address may be mistyped, or the page has been moved or removed.')],
            419 => [__('Session expired'), __('Reload the page and try again.')],
            429 => [__('Too many requests'), __('Wait a moment before trying again.')],
            503 => [__('Down for maintenance'), __('We will be back shortly.')],
            default => [__('Something went wrong'), __('The error has been logged. Try again in a moment.')],
        };
    }

    /** @return list<array{label: string, url: string}> the first one is the main action */
    private function actions(int $status, Area $area, Request $request): array
    {
        $admin = $area === Area::Admin;
        $home = $admin && Route::has('admin.dashboard')
            ? ['label' => __('Go to dashboard'), 'url' => route('admin.dashboard')]
            : ['label' => __('Go to homepage'), 'url' => url('/')];

        return match ($status) {
            403 => [$home, ...$this->signIn($admin ? 'admin' : 'web', $admin ? 'admin.login' : 'login')],
            404 => [$home],
            419 => [['label' => __('Reload page'), 'url' => $this->retryUrl($request)]],
            500 => [['label' => __('Try again'), 'url' => $this->retryUrl($request)], $home],
            default => [],
        };
    }

    /** @return list<array{label: string, url: string}> */
    private function signIn(string $guard, string $route): array
    {
        try {
            if (! Route::has($route) || auth()->guard($guard)->check()) {
                return [];
            }
        } catch (Throwable) {
            return [];
        }

        return [['label' => __('Sign in'), 'url' => route($route)]];
    }

    /** A form cannot be sent again by a link, so it leads back to the page of the form. */
    private function retryUrl(Request $request): string
    {
        if ($request->isMethodSafe()) {
            return $request->fullUrl();
        }
        $referer = (string) $request->headers->get('Referer');

        return str_starts_with($referer, $request->getSchemeAndHttpHost().'/') ? $referer : url('/');
    }

    private function documentTitle(string $title): string
    {
        try {
            return $this->container->make(PageRenderer::class)->fullTitle($title);
        } catch (Throwable) {
            return $title;
        }
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array{0: string, 1: string} the styled content and the whole document
     */
    private function themed(Area $area, int $status, array $variables, string $documentTitle): array
    {
        $design = $this->container->make(DesignContext::class);
        $previous = $design->area();
        $design->setArea($area);

        try {
            $this->selectTheme($design, $area);
            $files = $this->container->make(FileResolver::class);
            $engine = $this->container->make(TemplateEngine::class);

            $styles = implode("\n", array_map(
                fn (string $id) => (string) file_get_contents($files->staticFile($id)),
                ['Cosmos_Theme::css/error-theme.css', 'Cosmos_Theme::css/error.css'],
            ));
            $template = $files->findTemplate("Cosmos_Theme::error/{$status}") ?? $files->template('Cosmos_Theme::error/content');
            $body = $engine->render($template, $variables);

            return [
                "<style>\n{$styles}</style>\n{$body}",
                $engine->render($files->template('Cosmos_Theme::error/page'), [
                    ...$variables, 'documentTitle' => $documentTitle, 'styles' => $styles, 'body' => $body,
                ]),
            ];
        } finally {
            $design->setArea($previous);
        }
    }

    /** The theme chosen in the settings cannot be read without a working cache; the default one can. */
    private function selectTheme(DesignContext $design, Area $area): void
    {
        try {
            $design->theme();
        } catch (Throwable) {
            $code = $this->container->make(ScopeConfig::class)->defaults()['design/theme/'.$area->value] ?? null;
            $design->setTheme($this->container->make(ThemeRegistry::class)->get($area, (string) $code));
        }
    }

    /**
     * The files of the framework, read directly: for a broken theme or module setup.
     *
     * @param  array<string, mixed>  $variables
     * @return array{0: string, 1: string}
     */
    private function plain(Area $area, array $variables, string $documentTitle): array
    {
        $view = dirname(__DIR__, 3).'/modules/Cosmos/Theme/view';
        $styles = file_get_contents("{$view}/{$area->value}/web/css/error-theme.css")."\n"
            .file_get_contents("{$view}/base/web/css/error.css");
        $engine = $this->container->make(TemplateEngine::class);
        $body = $engine->render("{$view}/base/templates/error/content.blade.php", $variables);

        return [
            "<style>\n{$styles}</style>\n{$body}",
            $engine->render("{$view}/base/templates/error/page.blade.php", [
                ...$variables, 'documentTitle' => $documentTitle, 'styles' => $styles, 'body' => $body,
            ]),
        ];
    }
}
