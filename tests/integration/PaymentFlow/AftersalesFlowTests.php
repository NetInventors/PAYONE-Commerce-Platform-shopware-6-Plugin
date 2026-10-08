<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Integration\PaymentFlow;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\MoneyDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement\DeliveryResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\PausePaymentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\PaymentOperationResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneCommunicationException;
use NetInventors\PayoneCommercePlatform\Integration\Payment\CheckoutSnapshot;
use Psr\Log\NullLogger;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;

trait AftersalesFlowTests
{
    public function testCaptureUsesRemoteItemIdAndRepeatedOperationDoesNotDeliverAgain(): void
    {
        $this->mapped();
        $this->checkouts->expects(self::exactly(2))->method('get')->willReturnOnConsecutiveCalls(
            $this->checkout(),
            $this->checkout(
                'CAPTURED',
                499,
                itemStatuses: [
                    ['status' => 'DELIVERED', 'quantity' => 1],
                    ['status' => 'ORDERED', 'quantity' => 1],
                ],
            ),
        );
        $this->orders->expects(self::once())->method('deliver')->willReturnCallback(
            static function ($request): DeliveryResultDto {
                self::assertSame('remote-item', $request->items[0]->payoneItemId);
                self::assertSame(1, $request->items[0]->quantity);

                return new DeliveryResultDto(
                    'capture-test',
                    new MoneyDto(499, 'EUR'),
                    'CAPTURED',
                    null,
                    [],
                );
            },
        );
        $service   = $this->aftersales();
        $operation = Uuid::randomHex();
        $service->execute(
            self::TX,
            'capture',
            $operation,
            [self::ITEM => 1],
            false,
            '',
            Context::createDefaultContext(),
        );
        $service->execute(
            self::TX,
            'capture',
            $operation,
            [self::ITEM => 1],
            false,
            '',
            Context::createDefaultContext(),
        );
        self::assertSame(
            'completed',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_operation WHERE id = ?',
                [$operation],
            ),
        );
        $this->assertThrows(
            fn () => $service->execute(
                self::TX,
                'capture',
                $operation,
                [self::ITEM => 2],
                false,
                '',
                Context::createDefaultContext(),
            ),
            \InvalidArgumentException::class,
            409,
        );
    }
    public function testOvercaptureDoesNotSendMutation(): void
    {
        $this->mapped();
        $this->checkouts->method('get')->willReturn($this->checkout());
        $this->orders->expects(self::never())->method('deliver');
        $this->assertThrows(
            fn () => $this->aftersales()->execute(
                self::TX,
                'capture',
                Uuid::randomHex(),
                [self::ITEM => 3],
                false,
                '',
                Context::createDefaultContext(),
            ),
            \InvalidArgumentException::class,
        );
        self::assertSame(
            0,
            (int) $this->db->fetchOne('SELECT COUNT(*) FROM payone_commerce_platform_operation'),
        );
    }
    public function testTimedOutCaptureIsBlockedUntilReadConfirmsItsEffect(): void
    {
        $this->mapped();
        $this->checkouts->method('get')->willReturnOnConsecutiveCalls(
            $this->checkout(),
            $this->checkout(
                'CAPTURED',
                1198,
                itemStatus: 'DELIVERED',
            ),
        );
        $this->orders->expects(self::once())->method('deliver')->willThrowException($this->timeout());
        $operation = Uuid::randomHex();
        $service   = $this->aftersales();
        $this->assertThrows(
            fn () => $service->execute(
                self::TX,
                'capture',
                $operation,
                [],
                false,
                '',
                Context::createDefaultContext(),
            ),
            PayoneCommunicationException::class,
        );
        self::assertSame(
            'unknown',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_operation WHERE id = ?',
                [$operation],
            ),
        );
        $this->assertThrows(
            fn () => $service->execute(
                self::TX,
                'capture',
                Uuid::randomHex(),
                [],
                false,
                '',
                Context::createDefaultContext(),
            ),
            \RuntimeException::class,
            409,
        );
        $this->payments->refresh(self::TX, Context::createDefaultContext());
        self::assertSame(
            'completed',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_operation WHERE id = ?',
                [$operation],
            ),
        );
        $service->execute(
            self::TX,
            'capture',
            $operation,
            [],
            false,
            '',
            Context::createDefaultContext(),
        );
    }
    public function testPauseRequiresConfirmationAndThenRefundUsesExecution(): void
    {
        $this->profile->setTechnicalName('pcp_secured_invoice');
        $this->mapped('pcp_secured_invoice');
        $captured = $this->checkout(
            'CAPTURED',
            1198,
            itemStatus: 'DELIVERED',
        );
        $paused = $this->checkout(
            'PAUSED',
            1198,
            itemStatus: 'DELIVERED',
            actions: ['PAYMENT_EXECUTION'],
        );
        $refunded = $this->checkout(
            'PAUSED',
            1098,
            100,
            'DELIVERED',
            ['PAYMENT_EXECUTION'],
        );
        $this->checkouts->method('get')->willReturnOnConsecutiveCalls(
            $captured,
            $captured,
            $paused,
            $paused,
            $refunded,
        );
        $this->executions->expects(self::once())->method('pause')->willReturnCallback(
            function (): PausePaymentResultDto {
                self::assertSame('execution', $this->store->get(self::TX)['payment_flow']);

                return new PausePaymentResultDto('PAUSED');
            },
        );
        $this->executions->expects(self::once())->method('refund')->willReturnCallback(
            static function ($request): PaymentOperationResultDto {
                self::assertSame(100, $request->amount->amount);

                return new PaymentOperationResultDto(
                    'refund-test',
                    new MoneyDto(100, 'EUR'),
                    'REFUNDED',
                    null,
                );
            },
        );
        $this->orders->expects(self::never())->method('return');
        $service = $this->aftersales();
        $this->assertThrows(
            fn () => $service->execute(
                self::TX,
                'pause',
                Uuid::randomHex(),
                [],
                false,
                '',
                Context::createDefaultContext(),
            ),
            \InvalidArgumentException::class,
        );
        $service->execute(
            self::TX,
            'pause',
            Uuid::randomHex(),
            [],
            false,
            '',
            Context::createDefaultContext(),
            acceptExecutionFlow: true,
        );
        self::assertSame('paid', $this->store->get(self::TX)['state']);
        $service->execute(
            self::TX,
            'refund',
            Uuid::randomHex(),
            [],
            false,
            '',
            Context::createDefaultContext(),
            refundAmount: 100,
        );
        self::assertSame('refunded_partially', $this->coreState());
    }
    public function testExecutionRefundUsesTheNetBalanceAfterALargePartialRefund(): void
    {
        $this->mapped();
        $this->store->update(self::TX, ['payment_flow' => 'execution']);
        $before = $this->checkout(
            'PAUSED',
            398,
            800,
            'DELIVERED',
            ['PAYMENT_EXECUTION'],
        );
        $after = $this->checkout(
            'REFUNDED',
            0,
            1198,
            'RETURNED',
            ['PAYMENT_EXECUTION'],
        );
        $this->checkouts->expects(self::exactly(3))->method('get')->willReturnOnConsecutiveCalls(
            $before,
            $before,
            $after,
        );
        $this->executions->expects(self::once())->method('refund')->willReturnCallback(
            static function ($request): PaymentOperationResultDto {
                self::assertSame(398, $request->amount->amount);

                return new PaymentOperationResultDto(
                    'refund-test',
                    new MoneyDto(398, 'EUR'),
                    'REFUNDED',
                    null,
                );
            },
        );
        $service = $this->aftersales();
        $this->assertThrows(
            fn () => $service->execute(
                self::TX,
                'refund',
                Uuid::randomHex(),
                [],
                false,
                '',
                Context::createDefaultContext(),
                refundAmount: 399,
            ),
            \InvalidArgumentException::class,
        );
        self::assertSame('refunded_partially', $this->coreState());
        $service->execute(
            self::TX,
            'refund',
            Uuid::randomHex(),
            [],
            false,
            '',
            Context::createDefaultContext(),
            refundAmount: 398,
        );
        self::assertSame('refunded', $this->coreState());
    }
    public function testDiscountCartIsCapturedWithFullTypeAndNoSdkItems(): void
    {
        $this->mapped();
        $before = $this->discountCheckout('ORDERED');
        $after  = $this->discountCheckout('DELIVERED');
        $this->store->update(self::TX, ['snapshot' => CheckoutSnapshot::fromDto($before)]);
        $this->checkouts->expects(self::exactly(2))->method('get')->willReturnOnConsecutiveCalls($before, $after);
        $this->orders->expects(self::once())->method('deliver')->willReturnCallback(
            static function ($request): DeliveryResultDto {
                self::assertSame(
                    \NetInventors\PayoneCommercePlatform\Core\Payone\Enum\OperationType::Full,
                    $request->type,
                );
                self::assertSame([], $request->items);
                $mapper = new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\OrderManagementSdkMapper(
                    new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommonSdkMapper(),
                    new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentMethodSdkMapper(new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommonSdkMapper()),
                );
                $sdk = $mapper->mapDeliverRequest($request);
                self::assertSame('FULL', $sdk->getDeliverType()->value);
                self::assertNull($sdk->getDeliverItems());

                return new DeliveryResultDto(
                    'capture-test',
                    new MoneyDto(1198, 'EUR'),
                    'CAPTURED',
                    null,
                    [],
                );
            },
        );
        $operation = Uuid::randomHex();
        $this->aftersales()->execute(
            self::TX,
            'capture',
            $operation,
            [],
            false,
            '',
            Context::createDefaultContext(),
        );
        self::assertSame(
            'completed',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_operation WHERE id = ?',
                [$operation],
            ),
        );
        self::assertSame('paid', $this->coreState());
    }
    public function testDiscountCartCannotSendAPartialCapture(): void
    {
        $this->mapped();
        $before = $this->discountCheckout('ORDERED');
        $this->store->update(self::TX, ['snapshot' => CheckoutSnapshot::fromDto($before)]);
        $this->checkouts->expects(self::once())->method('get')->willReturn($before);
        $this->orders->expects(self::never())->method('deliver');
        $this->assertThrows(
            fn () => $this->aftersales()->execute(
                self::TX,
                'capture',
                Uuid::randomHex(),
                [self::ITEM => 1],
                false,
                '',
                Context::createDefaultContext(),
            ),
            \InvalidArgumentException::class,
        );
        self::assertSame(
            0,
            (int) $this->db->fetchOne('SELECT COUNT(*) FROM payone_commerce_platform_operation'),
        );
    }
    public function testQueueCompletesATimedOutPartialCaptureWithoutRecalculatingItsRequest(): void
    {
        $this->mapped();
        $operation = Uuid::randomHex();
        $partial   = $this->checkout(
            'CAPTURED',
            499,
            itemStatuses: [
                ['status' => 'ORDERED', 'quantity' => 1],
                ['status' => 'DELIVERED', 'quantity' => 1],
            ],
        );
        $this->checkouts->expects(self::exactly(2))->method('get')->willReturnOnConsecutiveCalls($this->checkout(), $partial);
        $this->orders->expects(self::once())->method('deliver')->willThrowException($this->timeout());
        $this->assertThrows(
            fn () => $this->aftersales()->execute(
                self::TX,
                'capture',
                $operation,
                [self::ITEM => 1],
                false,
                'CONSUMER_REQUEST',
                Context::createDefaultContext(),
            ),
            PayoneCommunicationException::class,
        );
        $this->enqueue(
            $operation,
            'capture',
            [self::ITEM => 1],
        );
        (new \NetInventors\PayoneCommercePlatform\Integration\Aftersales\AftersalesQueue(
            $this->queue,
            $this->operations,
            $this->aftersales(),
            $this->payments,
            new NullLogger(),
        ))->run();
        self::assertSame(
            'completed',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_aftersales_queue WHERE id = ?',
                [$operation],
            ),
        );
        self::assertSame(
            'completed',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_operation WHERE id = ?',
                [$operation],
            ),
        );
        self::assertSame('paid_partially', $this->coreState());
    }
    public function testQueueKeepsAnUnknownCapturePendingWithoutAnotherFinancialPost(): void
    {
        $this->mapped();
        $operation = Uuid::randomHex();
        $this->checkouts->expects(self::exactly(2))->method('get')->willReturn($this->checkout());
        $this->orders->expects(self::once())->method('deliver')->willThrowException($this->timeout());
        $this->assertThrows(
            fn () => $this->aftersales()->execute(
                self::TX,
                'capture',
                $operation,
                [self::ITEM => 1],
                false,
                'CONSUMER_REQUEST',
                Context::createDefaultContext(),
            ),
            PayoneCommunicationException::class,
        );
        $this->enqueue(
            $operation,
            'capture',
            [self::ITEM => 1],
        );
        (new \NetInventors\PayoneCommercePlatform\Integration\Aftersales\AftersalesQueue(
            $this->queue,
            $this->operations,
            $this->aftersales(),
            $this->payments,
            new NullLogger(),
        ))->run();
        self::assertSame(
            'pending',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_aftersales_queue WHERE id = ?',
                [$operation],
            ),
        );
        self::assertSame(
            1,
            (int) $this->db->fetchOne(
                'SELECT attempts FROM payone_commerce_platform_aftersales_queue WHERE id = ?',
                [$operation],
            ),
        );
        self::assertSame(
            'unknown',
            $this->db->fetchOne(
                'SELECT state FROM payone_commerce_platform_operation WHERE id = ?',
                [$operation],
            ),
        );
    }
}
