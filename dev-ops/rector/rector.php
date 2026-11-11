<?php

declare(strict_types=1);

use Devable\RectorphpJunit\JunitOutputFormatter;
use Frosh\Rector\Set\ShopwareSetList;
use Rector\Config\RectorConfig;
use Rector\Symfony\CodeQuality\Rector\Class_\EventSubscriberToAttributeRector;
use Rector\Symfony\Symfony73\Rector\Class_\GetFiltersAndFunctionsToAsTwigAttributeRector;

return static function (RectorConfig $rectorConfig): void {
    $baseDir = dirname(__DIR__, 2);

    $rectorConfig->paths([ $baseDir ]);

    $rectorConfig->singleton(
        JunitOutputFormatter::class,
        static fn () => new JunitOutputFormatter(),
    );

    $rectorConfig->skip([
        $baseDir . '/dev-ops',
        $baseDir . '/local-repository',
        $baseDir . '/manual',
        $baseDir . '/src/DependencyInjection/*Configuration.php',
        $baseDir . '/src/Resources',
        $baseDir . '/tests',
        $baseDir . '/vendor',

        EventSubscriberToAttributeRector::class,
        GetFiltersAndFunctionsToAsTwigAttributeRector::class,
    ]);

    $rectorConfig->sets([
        ShopwareSetList::SHOPWARE_6_7_0,
    ]);
};
