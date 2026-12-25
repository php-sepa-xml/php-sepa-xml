<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/rector.php',
    ])
    // without arguments, the PHP version is taken from composer.json
    ->withPhpSets()
    ->withTypeCoverageLevel(0);
