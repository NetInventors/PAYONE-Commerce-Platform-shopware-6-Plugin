<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Tests\Integration\PaymentFlow;

use Shopware\Core\Framework\Context;

trait WebhookFlowTests
{
    public function testSignedWebhookIsIdempotentAndOlderEventsDoNotUndoPayment(): void
    {
        $this->mapped();
        $processor = $this->webhooks();
        $body      = $this->event(
            'event-1',
            '2026-10-06T12:00:00Z',
            1198,
        );
        $processor->process(
            $body,
            'test-key',
            $this->signature($body),
        );
        $processor->process(
            $body,
            'test-key',
            $this->signature($body),
        );
        $old = $this->event(
            'event-old',
            '2026-10-06T11:00:00Z',
            0,
        );
        $processor->process(
            $old,
            'test-key',
            $this->signature($old),
        );
        self::assertSame('paid', $this->coreState());
        self::assertSame('paid', $this->store->get(self::TX)['state']);
        self::assertSame(
            2,
            (int) $this->db->fetchOne('SELECT COUNT(*) FROM payone_commerce_platform_webhook'),
        );
        self::assertStringNotContainsString(
            'apiSecret',
            (string) $this->db->fetchOne('SELECT snapshot FROM payone_commerce_platform_transaction'),
        );
    }
    public function testWebhookIdCannotBeReusedWithAnotherSignedBody(): void
    {
        $this->mapped();
        $processor = $this->webhooks();
        $body      = $this->event(
            'event-1',
            '2026-10-06T12:00:00Z',
            1198,
        );
        $processor->process(
            $body,
            'test-key',
            $this->signature($body),
        );
        $changed = $this->event(
            'event-1',
            '2026-10-06T12:00:00Z',
            1,
        );
        $this->assertThrows(
            fn () => $processor->process(
                $changed,
                'test-key',
                $this->signature($changed),
            ),
            \InvalidArgumentException::class,
            409,
        );
        self::assertSame('paid', $this->coreState());
    }
    public function testPaymentOnlyWebhookResolvesByReferenceAndReadsAggregate(): void
    {
        $this->mapped();
        $body = \PayoneCommercePlatform\Shopware6\Tests\Unit\JsonSerializerFactory::create()->encode(
            [
                'id'         => 'payment-only',
                'merchantId' => 'merchant-test',
                'created'    => '2026-10-06T12:00:00Z',
                'type'       => 'payment.captured',
                'payment'    => [
                    'id'            => 'payment-test',
                    'status'        => 'CAPTURED',
                    'paymentOutput' => [
                        'references' => [
                            'merchantReference' => substr(
                                self::TX,
                                0,
                                20,
                            ),
                        ],
                    ],
                ],
            ],
        );
        $this->webhooks()->process(
            $body,
            'test-key',
            $this->signature($body),
        );
        self::assertSame('pending', $this->store->get(self::TX)['state']);
        self::assertSame('payment-test', $this->store->get(self::TX)['payment_id']);
        $this->checkouts->expects(self::once())->method('get')->willReturn($this->checkout('CAPTURED', 1198));
        $this->payments->finalize(self::TX, Context::createDefaultContext());
        self::assertSame('paid', $this->coreState());
    }
    public function testUnrelatedMerchantEventIsAcknowledgedAndBadTimestampIsRejected(): void
    {
        $body = str_replace(
            'checkout-test',
            'foreign-checkout',
            $this->event(
                'unrelated',
                '2026-10-06T12:00:00Z',
                1198,
            ),
        );
        $this->webhooks()->process(
            $body,
            'test-key',
            $this->signature($body),
        );
        self::assertSame(
            0,
            (int) $this->db->fetchOne('SELECT COUNT(*) FROM payone_commerce_platform_webhook'),
        );
        $invalid = $this->event(
            'invalid-date',
            'yesterday',
            1198,
        );
        $this->assertThrows(
            fn () => $this->webhooks()->process(
                $invalid,
                'test-key',
                $this->signature($invalid),
            ),
            \InvalidArgumentException::class,
            400,
        );
    }
    public function testCheckoutWebhookWithoutCaptureStatusDoesNotTurnAuthorizationIntoPaid(): void
    {
        $this->mapped();
        $this->payments->saveCheckout(
            $this->store->get(self::TX),
            $this->checkout('PENDING_CAPTURE'),
            Context::createDefaultContext(),
        );
        self::assertSame('authorized', $this->coreState());
        $body = $this->event(
            'captured-checkout',
            gmdate('Y-m-d\\TH:i:s\\Z', time() + 60),
            1198,
        );
        $this->webhooks()->process(
            $body,
            'test-key',
            $this->signature($body),
        );
        self::assertSame('authorized', $this->coreState());
        self::assertTrue($this->store->get(self::TX)['snapshot']['needsRefresh']);
        $this->checkouts->expects(self::once())->method('get')->willReturn($this->checkout('CAPTURED', 1198));
        $this->payments->refresh(self::TX, Context::createDefaultContext());
        self::assertSame('paid', $this->coreState());
    }
    public function testWebhookOlderThanTheLastSyncDoesNotRollTheStateBack(): void
    {
        $this->mapped();
        $this->payments->saveCheckout(
            $this->store->get(self::TX),
            $this->checkout('CANCELLED', redirect: false),
            Context::createDefaultContext(),
        );
        self::assertSame('cancelled', $this->coreState());
        $scheduled = $this->store->get(self::TX)['next_sync_at'];
        // Created before the GET, delivered after it, e.g. redelivered after the shop answered 503.
        $body = $this->event(
            'late-capture',
            gmdate('Y-m-d\\TH:i:s\\Z', time() - 60),
            1198,
        );
        $this->webhooks()->process(
            $body,
            'test-key',
            $this->signature($body),
        );
        self::assertSame('cancelled', $this->coreState());
        self::assertSame('cancelled', $this->store->get(self::TX)['state']);
        // Not applied, but a GET checks whether it still says anything new.
        self::assertLessThan($scheduled, $this->store->get(self::TX)['next_sync_at']);
        self::assertSame(
            1,
            (int) $this->db->fetchOne('SELECT COUNT(*) FROM payone_commerce_platform_webhook'),
        );
    }
    public function testWebhookSignatureAndMerchantAreCheckedBeforePersisting(): void
    {
        $this->mapped();
        $processor = $this->webhooks();
        $this->assertThrows(
            fn () => $processor->process(
                'not-json',
                'test-key',
                'invalid',
            ),
            \InvalidArgumentException::class,
            401,
        );
        $foreign = str_replace(
            'merchant-test',
            'foreign-merchant',
            $this->event(
                'foreign',
                '2026-10-06T12:00:00Z',
                1198,
            ),
        );
        $this->assertThrows(
            fn () => $processor->process(
                $foreign,
                'test-key',
                $this->signature($foreign),
            ),
            \InvalidArgumentException::class,
            401,
        );
        self::assertSame(
            0,
            (int) $this->db->fetchOne('SELECT COUNT(*) FROM payone_commerce_platform_webhook'),
        );
    }
}
