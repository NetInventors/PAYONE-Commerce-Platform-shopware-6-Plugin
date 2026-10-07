<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDeviceDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\AuthorizationMode;
use NetInventors\PayoneCommercePlatform\Struct\PaymentProfileConfigStruct;
use Symfony\Component\HttpFoundation\Request;

final readonly class PaymentMethodContext
{
    /**
     * @param array<array-key, mixed> $extra
     * @param array<string, string> $input
     */
    public function __construct(
        public PaymentProfileConfigStruct $profile,
        public array $extra,
        public array $input,
        public Request $request,
        public string $returnUrl,
        public string $reference,
    ) {
    }

    public function technicalName(): string
    {
        return $this->profile->getTechnicalName();
    }

    public function authorizationMode(): AuthorizationMode
    {
        return in_array(
            $this->profile->getAuthorizationMethod(),
            ['sale', 'authorization'],
            true,
        ) ? AuthorizationMode::Sale : AuthorizationMode::PreAuthorization;
    }

    public function customerDevice(): CustomerDeviceDto
    {
        return new CustomerDeviceDto(
            $this->request->getClientIp(),
            $this->input['deviceToken'] ?? null,
            $this->request->headers->get('accept'),
            mb_substr(
                $this->request->headers->get('user-agent') ?? '',
                0,
                255,
            ),
        );
    }
}
