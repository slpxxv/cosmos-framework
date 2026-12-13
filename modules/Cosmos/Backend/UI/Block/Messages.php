<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block;

use Cosmos\Backend\Application\Service\Messages as MessageStore;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class Messages extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly MessageStore $messages)
    {
        parent::__construct($files, $engine);
    }

    /** @return list<array{type: string, text: string}> */
    public function getMessages(): array
    {
        $messages = $this->messages->pull();
        $errors = session('errors');
        if ($errors !== null && $errors->any() && $this->getData('summarize_errors', true)) {
            $messages[] = ['type' => 'error', 'text' => __('Please correct the highlighted fields.')];
        }

        return $messages;
    }
}
