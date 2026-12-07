<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Element;

class Text extends AbstractBlock
{
    protected function renderHtml(): string
    {
        return (string) $this->getData('text', '');
    }
}
