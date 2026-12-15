<?php

use Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector;
use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\ClassMethod\NarrowObjectReturnTypeRector;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;

return RectorConfig::configure()
    ->withPaths([__DIR__.'/config', __DIR__.'/src'])
    ->withPhpSets()
    ->withComposerBased(symfony: true)
    ->withPreparedSets(deadCode: true, codeQuality: true, typeDeclarations: true)
    ->withImportNames(importShortClasses: false)
    ->withSkip([
        ExplicitNullableObjectInstanceRector::class,
        NarrowObjectReturnTypeRector::class,
        SafeDeclareStrictTypesRector::class,
    ]);
