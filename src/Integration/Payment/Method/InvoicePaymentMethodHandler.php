<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodContext;

final readonly class InvoicePaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public function __construct()
    {
        parent::__construct(['pcp_invoice']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto|null
    {
        return null;
    }
}
