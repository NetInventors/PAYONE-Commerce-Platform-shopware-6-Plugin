<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment;

use NetInventors\PayoneCommercePlatform\Integration\Security\StorefrontGuard;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Payment\Cart\PaymentHandler\AbstractPaymentHandler;
use Shopware\Core\Checkout\Payment\Cart\PaymentHandler\PaymentHandlerType;
use Shopware\Core\Checkout\Payment\Cart\PaymentTransactionStruct;
use Shopware\Core\Checkout\Payment\PaymentException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Struct\Struct;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

abstract class AbstractPcpPaymentHandler extends AbstractPaymentHandler
{
    public function __construct(
        private readonly PaymentOrchestrator $payments,
        private readonly PaymentSettings $settings,
        private readonly PaymentMethodBuilder $methods,
        private readonly StorefrontGuard $guard,
        private readonly RequestStack $requests,
    ) {
    }

    #[\Override]
    public function supports(
        PaymentHandlerType $type,
        string $paymentMethodId,
        Context $context,
    ): bool {
        return false;
    }

    #[\Override]
    public function validate(
        Cart $cart,
        RequestDataBag $dataBag,
        SalesChannelContext $context,
    ): Struct|null {
        try {
            $request = $this->requests->getCurrentRequest() ?? throw new \RuntimeException('Missing payment request.');
            $profile = $this->settings->profile(
                $context->getPaymentMethod()->getId(),
                $context->getSalesChannelId(),
                $context->getContext(),
            );
            $input = PaymentInput::fromArray($dataBag->all('pcpPayment'));
            $this->guard->verify(
                $request,
                $context->getSalesChannelId(),
                $context->getPaymentMethod()->getId(),
                $input['csrf'] ?? null,
            );
            $this->methods->validate(
                $profile->getTechnicalName(),
                $input,
                $this->settings->extra(
                    $context->getPaymentMethod()->getId(),
                    $context->getSalesChannelId(),
                    $context->getContext(),
                ),
            );
            $this->settings->credentials($profile, $this->settings->environment($context->getSalesChannelId()));

            // Shopware serializes validate() results to order_transaction.validation_data.
            // Payment credentials must remain in this request only.
            return null;
        } catch (\Throwable $error) {
            throw PaymentException::validatePreparedPaymentInterrupted('Please check the payment details and try again.');
        }
    }

    #[\Override]
    public function pay(
        Request $request,
        PaymentTransactionStruct $transaction,
        Context $context,
        Struct|null $validateStruct,
    ): RedirectResponse|null {
        try {
            $input    = PaymentInput::fromArray($request->getPayload()->all('pcpPayment'));
            $redirect = $this->payments->pay(
                $transaction->getOrderTransactionId(),
                $transaction->getReturnUrl() ?? throw new \RuntimeException('Missing payment return URL.'),
                $input,
                $request,
                $context,
            );

            if (null !== $redirect && '' !== $redirect) {
                return new RedirectResponse($redirect);
            }
            $this->payments->finalize($transaction->getOrderTransactionId(), $context);

            return null;
        } catch (\Throwable $error) {
            if ($this->payments->isPendingOrSettled($transaction->getOrderTransactionId())) {
                return null;
            }

            throw PaymentException::asyncProcessInterrupted(
                $transaction->getOrderTransactionId(),
                'The payment could not be completed. Please check its status before trying again.',
            );
        }
    }

    #[\Override]
    public function finalize(
        Request $request,
        PaymentTransactionStruct $transaction,
        Context $context,
    ): void {
        try {
            $record = $this->payments->finalize($transaction->getOrderTransactionId(), $context);

            if (in_array(
                $record['state'],
                [
                    'failed',
                    'cancelled',
                    'rejected',
                ],
                true,
            )) {
                throw new \RuntimeException('Payment rejected.');
            }
        } catch (\Throwable $error) {
            if ($this->payments->isPendingOrSettled($transaction->getOrderTransactionId())) {
                return;
            }

            throw PaymentException::asyncProcessInterrupted(
                $transaction->getOrderTransactionId(),
                'The payment has not been confirmed. Please check its status.',
            );
        }
    }
}
