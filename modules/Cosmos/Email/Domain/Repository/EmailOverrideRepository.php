<?php

declare(strict_types=1);

namespace Cosmos\Email\Domain\Repository;

use Cosmos\Email\Domain\Model\EmailOverride;

interface EmailOverrideRepository
{
    public function find(string $code): ?EmailOverride;

    public function save(EmailOverride $override): void;

    public function delete(string $code): void;
}
