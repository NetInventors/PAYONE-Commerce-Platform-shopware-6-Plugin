<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment;

use NetInventors\PayoneCommercePlatform\Integration\Security\StorefrontGuard;
use Psr\Log\LoggerInterface;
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
        private readonly LoggerInterface $logger,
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
            // Invalid customer input is expected behaviour; configuration and security problems remain errors.
            $this->logFailure('PAYONE payment validation failed.', $error, [
                'payment_method_id' => $context->getPaymentMethod()->getId(),
                'sales_channel_id'  => $context->getSalesChannelId(),
            ], $error instanceof PaymentInputException);

            throw PaymentException::validatePreparedPaymentInterrupted('Please check the payment details and try again.', $error);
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
            // No redirect (e.g. SEPA direct debit): the payment is already decided and finalized here.
            $record = $this->payments->finalize($transaction->getOrderTransactionId(), $context);
        } catch (\Throwable $error) {
            $pending = $this->payments->isPendingOrSettled($transaction->getOrderTransactionId());
            $this->logFailure(
                $pending ? 'PAYONE payment failed, transaction remains pending.' : 'PAYONE payment failed.',
                $error,
                ['order_transaction_id' => $transaction->getOrderTransactionId()],
                $pending,
            );

            if ($pending) {
                return null;
            }

            throw PaymentException::asyncProcessInterrupted(
                $transaction->getOrderTransactionId(),
                'The payment could not be completed. Please check its status before trying again.',
                $error,
            );
        }
        $this->assertNotRejected(
            $record,
            $transaction->getOrderTransactionId(),
            'The payment could not be completed. Please check its status before trying again.',
        );

        return null;
    }

    #[\Override]
    public function finalize(
        Request $request,
        PaymentTransactionStruct $transaction,
        Context $context,
    ): void {
        try {
            $record = $this->payments->finalize($transaction->getOrderTransactionId(), $context);
        } catch (\Throwable $error) {
            $pending = $this->payments->isPendingOrSettled($transaction->getOrderTransactionId());
            $this->logFailure(
                $pending ? 'PAYONE payment finalization failed, transaction remains pending.' : 'PAYONE payment finalization failed.',
                $error,
                ['order_transaction_id' => $transaction->getOrderTransactionId()],
                $pending,
            );

            if ($pending) {
                $this->payments->closeReturnWindow($transaction->getOrderTransactionId());

                return;
            }

            throw PaymentException::asyncProcessInterrupted(
                $transaction->getOrderTransactionId(),
                'The payment has not been confirmed. Please check its status.',
                $error,
            );
        }

        $this->assertNotRejected(
            $record,
            $transaction->getOrderTransactionId(),
            'The payment has not been confirmed. Please check its status.',
        );
        // Shopware leaves the transaction state alone from here on; a later rejection must come from sync.
        // On the throwing paths above the window stays open, because Shopware fails the transaction itself.
        $this->payments->closeReturnWindow($transaction->getOrderTransactionId());
    }

    /**
     * Throwing lets Shopware set the transaction to failed and offer another payment method.
     * A rejection (e.g. the customer cancelled at the provider) is an expected outcome, not a plugin error.
     *
     * @param array{state: string} $record
     */
    private function assertNotRejected(array $record, string $transactionId, string $message): void
    {
        if (!in_array(
            $record['state'],
            [
                'failed',
                'cancelled',
                'rejected',
            ],
            true,
        )) {
            return;
        }
        $this->logger->warning(
            'PAYONE payment was rejected.',
            ['order_transaction_id' => $transactionId, 'state' => $record['state']],
        );

        throw PaymentException::asyncProcessInterrupted($transactionId, $message);
    }

    /**
     * The customer only sees a generic message, so the cause has to be logged here.
     * Expected outcomes only warrant a warning: a pending transaction that webhook or sync will still resolve,
     * or invalid customer input.
     *
     * @param array<string, string> $context
     */
    private function logFailure(string $message, \Throwable $error, array $context, bool $expected = false): void
    {
        $context += [
            'exception_class'   => $error::class,
            'exception_message' => $error->getMessage(),
            'code'              => $error->getCode(),
        ];

        if ($expected) {
            $this->logger->warning($message, $context);

            return;
        }
        $this->logger->error($message, $context);
    }
}