<?php

declare(strict_types=1);

namespace Acme\Home\UI\Block;

use Cosmos\Framework\View\Element\Template;

final class Intro extends Template
{
    protected function beforeToHtml(): void
    {
        $this->setData('reports', array_values(array_filter([
            $this->report('reports/pagespeed.html', __('PageSpeed result')),
            $this->report('reports/bundle.html', __('Bundle size analysis')),
        ])));
    }

    /** @return array{url: string, label: string}|null */
    private function report(string $file, string $label): ?array
    {
        return is_file(public_path($file)) ? ['url' => '/'.$file, 'label' => $label] : null;
    }
}
