<?php

declare(strict_types=1);

namespace Cosmos\Email\Application\Service;

use Cosmos\Email\Domain\Exception\InvalidEmailTemplate;
use Cosmos\Email\Domain\Model\EmailDefinition;
use Cosmos\Framework\Module\ModuleRegistry;

final readonly class EmailCatalog
{
    public function __construct(private ModuleRegistry $modules) {}

    /** @return array<string, EmailDefinition> */
    public function all(): array
    {
        $emails = [];
        foreach ($this->modules->collect('emails.php') as $declared) {
            foreach ($declared as $code => $email) {
                $emails[$code] = new EmailDefinition(
                    $code,
                    $email['label'] ?? $code,
                    $email['subject'],
                    $email['template'],
                    $email['variables'] ?? [],
                    $email['required'] ?? [],
                );
            }
        }

        return $emails;
    }

    public function get(string $code): EmailDefinition
    {
        return $this->all()[$code] ?? throw new InvalidEmailTemplate(sprintf('Unknown e-mail "%s".', $code));
    }
}
