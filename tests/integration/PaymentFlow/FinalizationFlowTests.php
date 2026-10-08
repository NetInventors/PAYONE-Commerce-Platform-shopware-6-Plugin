<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Integration\PaymentFlow;

use NetInventors\PayoneCommercePlatform\Provider\PayPal\PaymentHandler\PayPalV2PaymentHandler;
use Shopware\Core\Checkout\Payment\Cart\PaymentTransactionStruct;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

trait FinalizationFlowTests
{
    public function testFinalizeTimeoutKeepsUnconfirmedTransactionPending(): void
    {
        $this->mapped();
        $this->checkouts->expects(self::once())->method('get')->willThrowException($this->timeout());
        $handler = new PayPalV2PaymentHandler(
            $this->payments,
            $this->settings,
            \NetInventors\PayoneCommercePlatform\Tests\Unit\PaymentMethodBuilderFactory::create(),
            $this->guard,
            $this->requests,
            new \Psr\Log\NullLogger(),
        );
        $handler->finalize(
            $this->request,
            new PaymentTransactionStruct(self::TX, 'https://shop.example/return'),
            Context::createDefaultContext(),
        );
        self::assertSame('pending', $this->store->get(self::TX)['state']);
        self::assertSame('open', $this->coreState());
    }
    public function testFinalizeTimeoutDoesNotReplaceAConfirmedChargebackWithFailure(): void
    {
        $this->mapped();
        $this->store->update(self::TX, ['state' => 'chargeback']);
        $this->db->update(
            'order_transaction',
            ['state_id' => $this->stateIds['chargeback']],
            ['id' => Uuid::fromHexToBytes(self::TX)],
        );
        $this->checkouts->expects(self::once())->method('get')->willThrowException($this->timeout());
        $handler = new PayPalV2PaymentHandler(
            $this->payments,
            $this->settings,
            \NetInventors\PayoneCommercePlatform\Tests\Unit\PaymentMethodBuilderFactory::create(),
            $this->guard,
            $this->requests,
            new \Psr\Log\NullLogger(),
        );
        $handler->finalize(
            $this->request,
            new PaymentTransactionStruct(self::TX, 'https://shop.example/return'),
            Context::createDefaultContext(),
        );
        self::assertSame('chargeback', $this->coreState());
        self::assertSame('chargeback', $this->store->get(self::TX)['state']);
    }
    public function testHistoricalSettledPaymentsStopDailyPollingButUnresolvedPaymentsStayScheduled(): void
    {
        $this->mapped();
        $this->db->update(
            'payone_commerce_platform_transaction',
            ['created_at' => '2026-08-01 00:00:00.000'],
            ['order_transaction_id' => Uuid::fromHexToBytes(self::TX)],
        );
        $this->payments->saveCheckout(
            $this->store->get(self::TX),
            $this->checkout('CAPTURED', 1198),
            Context::createDefaultContext(),
        );
        self::assertNull($this->store->get(self::TX)['next_sync_at']);
        $this->payments->saveCheckout(
            $this->store->get(self::TX),
            $this->checkout('PENDING_CAPTURE'),
            Context::createDefaultContext(),
        );
        self::assertNotNull($this->store->get(self::TX)['next_sync_at']);
    }
}
