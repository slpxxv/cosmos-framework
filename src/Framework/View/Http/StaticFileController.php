<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Http;

use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\Theme\ThemeRegistry;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class StaticFileController
{
    private const array MIME = [
        'css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'json' => 'application/json',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf',
        'map' => 'application/json', 'txt' => 'text/plain',
    ];

    public function __construct(
        private DesignContext $design,
        private ThemeRegistry $themes,
        private FileResolver $files,
    ) {}

    public function __invoke(string $area, string $vendor, string $theme, string $path): BinaryFileResponse
    {
        $area = Area::tryFrom($area) ?? throw new NotFoundHttpException;
        $code = "{$vendor}/{$theme}";

        $this->design->setArea($area);
        if ($this->themes->has($area, $code)) {
            $this->design->setTheme($this->themes->get($area, $code));
        } elseif ($code !== '_/_') {
            throw new NotFoundHttpException;
        }

        $id = preg_match('#^([A-Z][A-Za-z0-9]*_[A-Z][A-Za-z0-9]*)/(.+)$#', $path, $m) ? "{$m[1]}::{$m[2]}" : $path;

        try {
            $file = $this->files->findStaticFile($id);
        } catch (\Throwable) {
            $file = null;
        }
        if ($file === null) {
            throw new NotFoundHttpException;
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        return new BinaryFileResponse($file, 200, [
            'Content-Type' => self::MIME[$extension] ?? 'application/octet-stream',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
