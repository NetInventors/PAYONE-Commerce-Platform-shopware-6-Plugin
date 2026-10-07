<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\CardPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\PaymentMethodHandlerInterface;
use NetInventors\PayoneCommercePlatform\Struct\PaymentProfileConfigStruct;
use Symfony\Component\HttpFoundation\Request;

final readonly class PaymentMethodBuilder
{
    public const CARD_PRODUCTS = CardPaymentMethodHandler::PRODUCTS;

    /** @var list<PaymentMethodHandlerInterface> */
    private array $handlers;

    /** @param iterable<PaymentMethodHandlerInterface> $handlers */
    public function __construct(
        iterable $handlers,
        private PaymentInputValidator $inputValidator,
    ) {
        $this->handlers = is_array($handlers)
            ? array_values($handlers)
            : iterator_to_array($handlers, false);
    }

    /**
     * @param array<string, string> $input
     * @param array<array-key, mixed> $extra
     */
    public function validate(string $method, array $input, array $extra): void
    {
        $this->handler($method)->validate($input, $extra);
    }

    /**
     * @param array<array-key, mixed> $extra
     * @param array<string, string> $input
     */
    public function build(
        PaymentProfileConfigStruct $profile,
        array $extra,
        array $input,
        Request $request,
        string $returnUrl,
        string $reference,
    ): PaymentMethodDto|null {
        return $this->handler($profile->getTechnicalName())->build(
            new PaymentMethodContext(
                $profile,
                $extra,
                $input,
                $request,
                $returnUrl,
                $reference,
            ),
        );
    }

    public function validIban(string $iban): bool
    {
        return $this->inputValidator->validIban($iban);
    }

    private function handler(string $method): PaymentMethodHandlerInterface
    {
        foreach ($this->handlers as $handler) {
            if ($handler->supports($method)) {
                return $handler;
            }
        }

        throw new \InvalidArgumentException('Unsupported PAYONE payment method.');
    }
}
