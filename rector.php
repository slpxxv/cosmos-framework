<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Cast\RecastingRemovalRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAllRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\FuncCall\AddArrayFunctionClosureParamTypeRector;
use RectorLaravel\Rector\Class_\DescriptionPropertyToDescriptionAttributeRector;
use RectorLaravel\Rector\Class_\FillablePropertyToFillableAttributeRector;
use RectorLaravel\Rector\Class_\HiddenPropertyToHiddenAttributeRector;
use RectorLaravel\Rector\Class_\ModelCastsPropertyToCastsMethodRector;
use RectorLaravel\Rector\Class_\SignaturePropertyToSignatureAttributeRector;
use RectorLaravel\Rector\Class_\TablePropertyToTableAttributeRector;
use RectorLaravel\Rector\Class_\WithoutIncrementingPropertyToWithoutIncrementingAttributeRector;
use RectorLaravel\Rector\MethodCall\AssertSeeToAssertSeeHtmlRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/modules',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withSkip([
        '*.blade.php',
        // These trust PHPDoc and could cause a TypeError
        AddArrayFunctionClosureParamTypeRector::class,
        AddArrowFunctionReturnTypeRector::class,
        RecastingRemovalRector::class,
        // These make the code harder to read
        AssertSeeToAssertSeeHtmlRector::class,
        ForeachToArrayAllRector::class,
        // Commands and models keep their settings in properties
        DescriptionPropertyToDescriptionAttributeRector::class,
        FillablePropertyToFillableAttributeRector::class,
        HiddenPropertyToHiddenAttributeRector::class,
        ModelCastsPropertyToCastsMethodRector::class,
        SignaturePropertyToSignatureAttributeRector::class,
        TablePropertyToTableAttributeRector::class,
        WithoutIncrementingPropertyToWithoutIncrementingAttributeRector::class,
    ])
    ->withPhpSets()
    ->withComposerBased(phpunit: true, laravel: true)
    ->withPreparedSets(deadCode: true, typeDeclarations: true)
    ->withCache(sys_get_temp_dir().'/rector-cosmos');
