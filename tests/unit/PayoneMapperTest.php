<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutInputDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\LineItemDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\TransactionReferenceDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\OrderManagement\CreateOrderRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\CardPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\WeroPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\AuthorizationMode;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\OperationType;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneMappingException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CheckoutSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommonSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\OrderManagementSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentMethodSdkMapper;
use PHPUnit\Framework\TestCase;
use PayoneCommercePlatform\Sdk\Models\OrderType;

final class PayoneMapperTest extends TestCase
{
    public function testAutoExecuteOrderKeepsShoppingCartAndOrderManagementFlow(): void
    {
        $mapper = $this->createCheckoutMapper();
        $input  = new CheckoutInputDto(
            lineItems: [new LineItemDto('local-id', 'SKU-1', 'Product', 1999, 1)],
            autoExecuteOrder: true,
            orderReference: new TransactionReferenceDto('order-reference'),
            paymentMethod: new CardPaymentMethodDto(
                1,
                AuthorizationMode::PreAuthorization,
                returnUrl: 'https://example.com/payment/return',
            ),
        );

        $sdkRequest = $mapper->mapInput($input);

        self::assertTrue($sdkRequest->isAutoExecuteOrder());
        self::assertCount(1, $sdkRequest->getShoppingCart()?->getItems() ?? []);
        self::assertSame(OrderType::FULL, $sdkRequest->getOrderRequest()?->getOrderType());
    }

    public function testAutoExecuteOrderWithoutShoppingCartIsRejected(): void
    {
        $mapper = $this->createCheckoutMapper();
        $input  = new CheckoutInputDto(
            autoExecuteOrder: true,
            orderReference: new TransactionReferenceDto('order-reference'),
            paymentMethod: new CardPaymentMethodDto(1, AuthorizationMode::PreAuthorization),
        );

        $this->expectException(PayoneMappingException::class);
        $mapper->mapInput($input);
    }

    public function testPartialOrderRequiresItems(): void
    {
        $commonMapper        = new CommonSdkMapper();
        $paymentMethodMapper = new PaymentMethodSdkMapper($commonMapper);
        $mapper              = new OrderManagementSdkMapper($commonMapper, $paymentMethodMapper);
        $request             = new CreateOrderRequest(
            'merchant',
            'case',
            'checkout',
            OperationType::Partial,
            new TransactionReferenceDto('order-reference'),
            new CardPaymentMethodDto(1, AuthorizationMode::PreAuthorization),
        );

        $this->expectException(PayoneMappingException::class);
        $mapper->mapCreateOrderRequest($request);
    }

    public function testWeroIsAlwaysSentAsDirectSaleWithoutCaptureTrigger(): void
    {
        // PAYONE only supports Wero as direct sale and ignores a requested pre-authorisation (sandbox: SALE CAPTURED).
        $input = (new PaymentMethodSdkMapper(new CommonSdkMapper()))
            ->map(new WeroPaymentMethodDto(900, 'https://shop.example/return'))
            ->getRedirectPaymentMethodSpecificInput();

        self::assertFalse($input?->getRequiresApproval());
        self::assertNull($input?->getPaymentProduct900SpecificInput());
    }

    private function createCheckoutMapper(): CheckoutSdkMapper
    {
        $commonMapper        = new CommonSdkMapper();
        $paymentMethodMapper = new PaymentMethodSdkMapper($commonMapper);

        return new CheckoutSdkMapper($commonMapper, $paymentMethodMapper);
    }
}
