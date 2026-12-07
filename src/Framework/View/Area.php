<?php

declare(strict_types=1);

namespace Cosmos\Framework\View;

enum Area: string
{
    case Admin = 'admin';
    case Frontend = 'frontend';

    public const string BASE = 'base';
}
