<?php

use Cosmos\Email\Domain\Repository\EmailOverrideRepository;
use Cosmos\Email\Infrastructure\Persistence\EloquentEmailOverrideRepository;

return [
    'singletons' => [EmailOverrideRepository::class => EloquentEmailOverrideRepository::class],
];
