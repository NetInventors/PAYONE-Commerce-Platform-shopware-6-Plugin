<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Service;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\ApiCredentialsProviderInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\ApiCredentialsDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\Environment;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneConfigurationException;

final readonly class PayoneApiCredentialsProvider implements ApiCredentialsProviderInterface
{
    public function __construct(
        private PluginConfigFactory $pluginConfigFactory,
    ) {
    }

    #[\Override]
    public function get(string|null $salesChannelId = null): ApiCredentialsDto
    {
        $pluginConfig = $this->pluginConfigFactory->create($salesChannelId);
        $environment  = Environment::tryFrom($pluginConfig->getEnvironment());

        if (null === $environment) {
            throw new PayoneConfigurationException(\sprintf(
                'Unsupported PAYONE environment "%s".',
                $pluginConfig->getEnvironment(),
            ));
        }

        if (Environment::Test === $environment) {
            return new ApiCredentialsDto(
                $pluginConfig->getTestApiKey(),
                $pluginConfig->getTestApiSecret(),
                $environment,
            );
        }

        return new ApiCredentialsDto(
            $pluginConfig->getApiKey(),
            $pluginConfig->getApiSecret(),
            $environment,
        );
    }
}
