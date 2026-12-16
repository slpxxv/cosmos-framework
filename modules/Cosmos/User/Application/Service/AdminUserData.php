<?php

declare(strict_types=1);

namespace Cosmos\User\Application\Service;

final readonly class AdminUserData
{
    public function __construct(
        public ?int $id,
        public string $name,
        public string $email,
        public int $roleId,
        public bool $active = true,
        public ?string $password = null,
        public ?string $locale = null,
    ) {}
}
