<?php

declare(strict_types=1);

namespace Cosmos\User\Domain\Event;

final readonly class AdminUserSaved
{
    public function __construct(public int $userId, public bool $created) {}
}
