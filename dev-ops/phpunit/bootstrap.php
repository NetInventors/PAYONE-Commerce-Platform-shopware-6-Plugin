<?php

declare(strict_types=1);

if (!is_file('/.dockerenv')) {
    include dirname(__DIR__, 2) . '/vendor/shopware/core/TestBootstrap.php';

    return;
}

use Shopware\Core\TestBootstrapper;

$pluginRoot         = dirname(__DIR__, 2);
$pathToComposerJson = $pluginRoot . '/composer.json';
$json               = json_decode(file_get_contents($pathToComposerJson), true, 512, \JSON_THROW_ON_ERROR);

$baseClass = $json['extra']['shopware-plugin-class'] ?? throw new \RuntimeException(
    'composer.json does not contain `extra.shopware-plugin-class`. Path: ' . $pathToComposerJson,
);

$baseClassParts = explode('\\', (string) $baseClass);
$pluginName     = $baseClassParts[array_key_last($baseClassParts)];

$loader = (new TestBootstrapper())
    ->addCallingPlugin($pluginRoot . '/composer.json')
    ->addActivePlugins($pluginName)
    ->setForceInstall(false)
    ->setForceInstallPlugins(true)
    ->bootstrap()
    ->getClassLoader()
;

$autoloadDev = $json['autoload-dev']['psr-4'] ?? [];

if ([] === $autoloadDev) {
    throw new \RuntimeException(
        'composer.json does not contain `autoload-dev.psr-4`. Path: ' . $pathToComposerJson,
    );
}

foreach ($json['autoload-dev']['psr-4'] as $ns => $path) {
    $loader->addPsr4($ns, realpath($pluginRoot . '/' . $path));
}
