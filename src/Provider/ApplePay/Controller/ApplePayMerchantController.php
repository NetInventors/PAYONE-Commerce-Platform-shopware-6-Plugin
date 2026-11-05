<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\ApplePay\Controller;

use PayoneCommercePlatform\Shopware6\Integration\Serialization\JsonSerializer;
use PayoneCommercePlatform\Shopware6\Integration\Storefront\StorefrontPaymentAccess;
use PayoneCommercePlatform\Shopware6\Provider\ApplePay\AppleMerchantValidator;
use PayoneCommercePlatform\Shopware6\Provider\ApplePay\PaymentMethod\ApplePayPaymentMethod;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Apple Pay merchant validation for the payment sheet in the storefront.
 */
#[Route(
    defaults: [
        '_routeScope'              => ['storefront'],
        '_loginRequired'           => true,
        '_loginRequiredAllowGuest' => true,
        'XmlHttpRequest'           => true,
    ],
)]
final class ApplePayMerchantController extends AbstractController
{
    public function __construct(
        private readonly StorefrontPaymentAccess $access,
        private readonly AppleMerchantValidator $apple,
        private readonly JsonSerializer $json,
    ) {
    }

    #[Route(
        path: '/pcp/apple/merchant',
        name: 'frontend.pcp.apple_merchant',
        methods: ['POST'],
    )]
    public function appleMerchant(Request $request, SalesChannelContext $context): JsonResponse
    {
        $this->access->authorize(
            $request,
            $context,
            ApplePayPaymentMethod::TECHNICAL_NAME,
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
}
