<?php

declare(strict_types=1);

if (!is_file('/.dockerenv')) {
    include dirname(__DIR__, 2) . '/vendor/shopware/core/TestBootstrap.php';

    return;
}

use Shopware\Core\Framework\Test\TestCaseBase\KernelLifecycleManager;
use Shopware\Core\TestBootstrapper;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;

if (!function_exists('array_last')) {
    function array_last(array $array) { return $array ? current(array_slice($array, -1)) : null; }
}

$forceInstall        = '1' === ($_SERVER['PHPUNIT_FORCE_INSTALL'] ?? '0');
$forceInstallPlugins = '1' === ($_SERVER['PHPUNIT_FORCE_INSTALL_PLUGINS'] ?? '0');
$requiredPlugins     = array_filter(
    array_map('trim', explode(',', $_SERVER['PHP_UNIT_REQUIRED_PLUGINS'] ?? '')),
    static fn(string $plugin): bool => '' !== $plugin,
);

$bootstrapper = new class(
    dirname(__DIR__, 2),
    $forceInstall,
    $forceInstallPlugins,
    $requiredPlugins
) extends TestBootstrapper {
    public function __construct(
        string $pluginRoot,
        bool $forceInstall,
        bool $forceInstallPlugins,
        array $requiredPlugins,
    ) {
        $pathToComposerJson = $pluginRoot . '/composer.json';
        $json               = json_decode(file_get_contents($pathToComposerJson), true, 512, \JSON_THROW_ON_ERROR);
        $autoloadDev        = $json['autoload-dev']['psr-4'] ?? [];

        if ([] === $autoloadDev) {
            throw new \RuntimeException(
                'composer.json does not contain `autoload-dev.psr-4`. Path: ' . $pathToComposerJson,
            );
        }

        $type = $json['type'] ?? null;

        if ('shopware-platform-plugin' === $type) {
            $baseClass = $json['extra']['shopware-plugin-class'] ?? throw new \RuntimeException(
                'composer.json does not contain `extra.shopware-plugin-class`. Path: ' . $pathToComposerJson,
            );

            $pluginName = array_last(explode('\\', (string) $baseClass));
            $plugins    = [ ...$requiredPlugins, $pluginName ];

            $this->addCallingPlugin($pluginRoot . '/composer.json');
            $this->addActivePlugins(...$plugins);
        }

        $this->setForceInstall($forceInstall);
        $this->setForceInstallPlugins($forceInstallPlugins);
        $this->bootstrap();

        $loader = $this->getClassLoader();

        foreach ($autoloadDev as $ns => $path) {
            $loader->addPsr4($ns, realpath($pluginRoot . '/' . $path));
        }

        if (!$forceInstall && !$forceInstallPlugins) {
            return;
        }

        $output = $this->getOutput();

        register_shutdown_function(static function () use ($plugins, $output): void {
            $kernel = KernelLifecycleManager::bootKernel();

            $application = new Application($kernel);
            $input       = new ArrayInput([
                'command'     => 'plugin:uninstall',
                'plugins'     => $plugins,
            ]);

            $input->setInteractive(false);

            $returnCode = $application->doRun($input, $output);

            if (Command::SUCCESS !== $returnCode) {
                $output->writeln(sprintf(
                    "<error>Plugin uninstall failed for: %s</error>",
                    implode(', ', $plugins),
                ));
            }
        });
    }
};
