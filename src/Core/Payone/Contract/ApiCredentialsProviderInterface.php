<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\ApiCredentialsDto;

interface ApiCredentialsProviderInterface
{
    public function get(string|null $salesChannelId = null): ApiCredentialsDto;
}
