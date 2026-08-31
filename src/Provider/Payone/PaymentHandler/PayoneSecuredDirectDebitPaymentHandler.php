<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentHandler;

use Shopware\Core\Checkout\Payment\Cart\PaymentHandler\AbstractPaymentHandler;
use Shopware\Core\Checkout\Payment\Cart\PaymentHandler\PaymentHandlerType;
use Shopware\Core\Checkout\Payment\Cart\PaymentTransactionStruct;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Struct\Struct;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

final class PayoneSecuredDirectDebitPaymentHandler extends AbstractPaymentHandler
{
    #[\Override]
    public function supports(PaymentHandlerType $type, string $paymentMethodId, Context $context): bool
    {
        return false;
    }

    #[\Override]
    public function pay(
        Request $request,
        PaymentTransactionStruct $transaction,
        Context $context,
        Struct|null $validateStruct,
    ): RedirectResponse|null {
        throw new \RuntimeException(\sprintf('%s does not implement payment processing yet.', self::class));
    }
}
