<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block;

use Cosmos\Framework\View\Element\Template;

final class PageTitle extends Template
{
    public function getTitle(): string
    {
        return (string) ($this->getData('title') ?: $this->getLayout()->head()->title);
    }
}
