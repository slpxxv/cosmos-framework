<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block\Widget;

use Cosmos\Framework\View\Element\AbstractBlock;

class Button extends AbstractBlock
{
    protected function renderHtml(): string
    {
        $label = e((string) $this->getData('label', ''));
        $class = 'btn btn--'.e((string) $this->getData('variant', 'secondary'));
        $attributes = '';

        if ($confirm = $this->getData('confirm')) {
            $attributes .= ' data-confirm="'.e((string) $confirm).'"';
        }

        $url = $this->getData('url') ?? ($this->getData('route') ? route($this->getData('route'), $this->getData('route_params', [])) : null);
        $form = $this->getData('form');
        $method = strtoupper((string) $this->getData('method', 'GET'));

        if ($url !== null && $method !== 'GET') {
            return sprintf(
                '<form method="post" action="%s" class="btn-form">%s%s<button type="submit" class="%s"%s>%s</button></form>',
                e($url), csrf_field(), method_field($method), $class, $attributes, $label
            );
        }

        if ($url !== null) {
            return sprintf('<a href="%s" class="%s"%s>%s</a>', e($url), $class, $attributes, $label);
        }

        return sprintf(
            '<button type="%s" class="%s"%s%s>%s</button>',
            $form ? 'submit' : 'button',
            $class,
            $form ? ' form="'.e((string) $form).'"' : '',
            $attributes,
            $label,
        );
    }
}
