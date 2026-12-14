<?php

use Cosmos\Config\Application\Service\ConfigReader;
use Cosmos\Config\Application\Service\StructureBuilder;
use Cosmos\Config\Domain\Repository\ConfigValueRepository;
use Cosmos\Config\Infrastructure\Persistence\EloquentConfigValueRepository;
use Cosmos\Framework\Config\ScopeConfig;

return [
    'singletons' => [
        ConfigValueRepository::class => EloquentConfigValueRepository::class,
        ConfigReader::class => ConfigReader::class,
        ScopeConfig::class => ConfigReader::class,
        StructureBuilder::class => StructureBuilder::class,
    ],
];
