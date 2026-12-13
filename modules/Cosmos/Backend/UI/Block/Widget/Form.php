<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block\Widget;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;
use LogicException;

class Form extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly FormHandler $handler)
    {
        parent::__construct($files, $engine);
        $this->template = 'Cosmos_Backend::widget/form';
    }

    public function getForm(): FormDefinition
    {
        $form = $this->getData('form');

        return $form instanceof FormDefinition
            ? $form
            : throw new LogicException(sprintf('Block "%s" needs a "form" argument extending %s.', $this->nameInLayout, FormDefinition::class));
    }

    /** @return list<FormField> */
    public function getFields(): array
    {
        return $this->handler->fields($this->getForm(), $this->getData('record_id'));
    }

    /** @return array<string, mixed> */
    public function getValues(): array
    {
        return $this->handler->values($this->getForm(), $this->getData('record_id'));
    }
}
