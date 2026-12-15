<?php

declare(strict_types=1);

namespace Cosmos\Email\Domain\Model;

final readonly class EmailDefinition
{
    /**
     * @param  list<string>  $variables
     * @param  list<string>  $required
     */
    public function __construct(
        public string $code,
        public string $label,
        public string $subject,
        public string $template,
        public array $variables = [],
        public array $required = [],
    ) {}
}
