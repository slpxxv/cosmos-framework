<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block;

use Cosmos\Framework\View\Element\Template;
use Illuminate\Contracts\Auth\Authenticatable;

final class UserMenu extends Template
{
    public function getUser(): ?Authenticatable
    {
        return auth()->guard('admin')->user();
    }

    public function getInitials(): string
    {
        $name = (string) ($this->getUser()->name ?? '?');
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];

        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    }
}
