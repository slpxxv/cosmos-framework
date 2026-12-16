<?php

use Cosmos\Framework\Acl\Authorization;
use Cosmos\User\Application\Acl\AclTree;
use Cosmos\User\Application\Acl\AdminAuthorization;
use Cosmos\User\Domain\Repository\AdminUserRepository;
use Cosmos\User\Domain\Repository\RoleRepository;
use Cosmos\User\Infrastructure\Persistence\EloquentAdminUserRepository;
use Cosmos\User\Infrastructure\Persistence\EloquentRoleRepository;

return [
    'singletons' => [
        AdminUserRepository::class => EloquentAdminUserRepository::class,
        RoleRepository::class => EloquentRoleRepository::class,
        AclTree::class => AclTree::class,
        Authorization::class => AdminAuthorization::class,
    ],
];
