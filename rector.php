<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php85\Rector\Property\AddOverrideAttributeToOverriddenPropertiesRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withSkip([
        AddOverrideAttributeToOverriddenPropertiesRector::class,
    ])
    ->withPhpSets()
    ->withRootFiles()
    ->withImportNames()
    ->withCache(__DIR__.'/tmp/rector')
    ->withComposerBased(laravel: true, pest: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        privatization: true,
        namedArgs: true,
        carbon: true,
        rectorPreset: true,
        laravelCodeQuality: true,
        laravelCollection: true,
        laravelTypeDeclarations: true,
        laravelTesting: true
    );
