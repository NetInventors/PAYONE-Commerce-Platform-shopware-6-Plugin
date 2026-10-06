<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentInformation;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentEventDto;

final readonly class PaymentInformationResultDto
{
    /** @param list<PaymentEventDto> $events */
    public function __construct(
        public string|null $commerceCaseId,
        public string|null $checkoutId,
        public string|null $merchantCustomerId,
        public string|null $paymentInformationId,
        public string|null $paymentChannel,
        public int|null $paymentProductId,
        public string|null $terminalId,
        public string|null $cardAcceptorId,
        public string|null $merchantReference,
        public \DateTimeImmutable|null $createdAt,
        public \DateTimeImmutable|null $lastUpdatedAt,
        public CardPaymentDetailsDto|null $cardPaymentDetails,
        public array $events,
    ) {
    }
}
