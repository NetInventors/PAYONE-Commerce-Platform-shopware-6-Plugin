<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Controller;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PayoneGatewayFactoryInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Authentication\GetAuthenticationTokensRequest;
use NetInventors\PayoneCommercePlatform\Integration\Logging\ApiAudit;
use NetInventors\PayoneCommercePlatform\Integration\Payment\OrderSnapshotBuilder;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentOrchestrator;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentSettings;
use NetInventors\PayoneCommercePlatform\Integration\Persistence\TransactionStore;
use NetInventors\PayoneCommercePlatform\Integration\Security\AppleMerchantValidator;
use NetInventors\PayoneCommercePlatform\Integration\Security\StorefrontGuard;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    defaults: [
        '_routeScope'              => ['storefront'],
        '_loginRequired'           => true,
        '_loginRequiredAllowGuest' => true,
        'XmlHttpRequest'           => true,
    ],
)]
final class StorefrontPaymentController extends AbstractController
{
    public function __construct(
        private readonly PaymentSettings $settings,
        private readonly StorefrontGuard $guard,
        private readonly PayoneGatewayFactoryInterface $gateways,
        private readonly ApiAudit $audit,
        private readonly AppleMerchantValidator $apple,
        private readonly TransactionStore $store,
        private readonly OrderSnapshotBuilder $orders,
        private readonly PaymentOrchestrator $payments,
        private readonly JsonSerializer $json,
    ) {
    }

    #[Route(
        path: '/pcp/token',
        name: 'frontend.pcp.token',
        methods: ['POST'],
    )]
    public function token(Request $request, SalesChannelContext $context): JsonResponse
    {
        $this->authorize(
            $request,
            $context,
            'pcp_card',
        );
        $last = (float) $request->getSession()->get('pcp_token_requested', 0);

        if (microtime(true) - $last < 2) {
            return $this->json(
                ['error' => 'Please wait before requesting another token.'],
                429,
                ['Retry-After' => '2'],
            );
        }
        $request->getSession()->set('pcp_token_requested', microtime(true));
        $profile = $this->settings->profile(
            $context->getPaymentMethod()->getId(),
            $context->getSalesChannelId(),
            $context->getContext(),
        );

        try {
            $gateway = $this->gateways->forCredentials(
                $this->settings->credentials($profile, $this->settings->environment($context->getSalesChannelId())),
            );
            $input = new GetAuthenticationTokensRequest($profile->getMerchantId());
            $token = $this->audit->call(
                'authentication.token',
                $input,
                static fn (GetAuthenticationTokensRequest $request) => $gateway->authentication()->createToken($request),
                [
                    'sales_channel_id'  => $context->getSalesChannelId(),
                    'payment_method_id' => $context->getPaymentMethod()->getId(),
                ],
            );

            if (in_array(
                $token->token,
                [
                    null,
                    '',
                    '0',
                ],
                true,
            )) {
                throw new \RuntimeException('Empty token.');
            }

            return $this->json(
                ['token' => $token->token, 'expiresAt' => $token->expiresAt?->format(DATE_ATOM)],
                200,
                ['Cache-Control' => 'no-store, private'],
            );
        } catch (\Throwable) {
            return $this->json(
                ['error' => 'Payment form is temporarily unavailable.'],
                503,
                ['Cache-Control' => 'no-store'],
            );
        }
    }

    #[Route(
        path: '/pcp/apple/merchant',
        name: 'frontend.pcp.apple_merchant',
        methods: ['POST'],
    )]
    public function appleMerchant(Request $request, SalesChannelContext $context): JsonResponse
    {
        $this->authorize(
            $request,
            $context,
            'pcp_apple_pay',
        );

        if (strlen($request->getContent()) > 4096) {
            return $this->json(['error' => 'Invalid request.'], 400);
        }

        try {
            /** @var mixed $url */
            $url = $this->json->decodeArray($request->getContent(), 8)['validationUrl'] ?? '';

            if (!is_string($url)) {
                throw new \InvalidArgumentException();
            }

            return $this->json(
                $this->apple->validate($url, $context),
                200,
                ['Cache-Control' => 'no-store, private'],
            );
        } catch (\Throwable) {
            return $this->json(
                ['error' => 'Apple Pay merchant validation failed.'],
                400,
                ['Cache-Control' => 'no-store'],
            );
        }
    }

    #[Route(
        path: '/pcp/status/{transactionId}',
        name: 'frontend.pcp.status',
        methods: ['GET'],
    )]
    public function status(
        string $transactionId,
        Request $request,
        SalesChannelContext $context,
    ): JsonResponse {
        if (!Uuid::isValid($transactionId)) {
            throw new AccessDeniedHttpException();
        }
        $record = $this->store->get($transactionId);

        if (null === $record || $record['sales_channel_id'] !== $context->getSalesChannelId()) {
            throw new AccessDeniedHttpException();
        }
        $transaction = $this->orders->load($transactionId, $context->getContext());
        $customer    = $context->getCustomer();
        $order       = $transaction->getOrder() ?? throw new \RuntimeException('Missing payment order.');

        if (null === $customer || $order->getOrderCustomer()?->getCustomerId() !== $customer->getId()) {
            throw new AccessDeniedHttpException();
        }

        // Read-only polling never creates a payment and uses the shared reconciliation schedule.
        return $this->json(
            ['state' => $record['state']],
            200,
            ['Cache-Control' => 'no-store, private'],
        );
    }

    private function authorize(
        Request $request,
        SalesChannelContext $context,
        string $method,
    ): void {
        if (!$context->getCustomer() || $context->getPaymentMethod()->getTechnicalName() !== $method) {
            throw new AccessDeniedHttpException();
        }
        $this->settings->profile(
            $context->getPaymentMethod()->getId(),
            $context->getSalesChannelId(),
            $context->getContext(),
        );
        $this->guard->verify(
            $request,
            $context->getSalesChannelId(),
            $context->getPaymentMethod()->getId(),
        );
    }
}
