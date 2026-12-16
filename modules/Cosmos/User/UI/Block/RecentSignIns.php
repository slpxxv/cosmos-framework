<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Block;

use Cosmos\Framework\View\Element\Template;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Support\Collection;

final class RecentSignIns extends Template
{
    /** @return Collection<int, AdminUserRecord> */
    public function getUsers(): Collection
    {
        return AdminUserRecord::query()
            ->whereNotNull('last_login_at')
            ->with('role')
            ->latest('last_login_at')
            ->limit((int) $this->getData('limit', 5))
            ->get();
    }
}
