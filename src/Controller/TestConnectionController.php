<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Controller;

use NetInventors\PayoneCommercePlatform\Core\Content\PaymentProfile\PaymentProfileCollection;
use NetInventors\PayoneCommercePlatform\Service\PaymentProfileResolver;
use NetInventors\PayoneCommercePlatform\Service\PluginConfigFactory;
use PayoneCommercePlatform\Sdk\ApiClient\AuthenticationApiClient;
use PayoneCommercePlatform\Sdk\CommunicatorConfiguration;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
final class TestConnectionController extends AbstractController
{
    public function __construct(
        private readonly PaymentProfileResolver $paymentProfileResolver,
        private readonly PluginConfigFactory $pluginConfigFactory,
        private readonly EntityRepository $paymentProfileRepository,
        private readonly LoggerInterface $payoneCommercePlatformLogger,
    ) {
    }

    #[Route(
        path: '/api/_action/payone-commerce-platform/test-connection',
        name: 'api.action.payone_commerce_platform.test_payment_method_connection',
        methods: [ 'POST' ],
    )]
    public function testConnection(Request $request, Context $context): JsonResponse
    {
        $paymentMethodId = $request->request->getString('paymentMethodId');
        $salesChannelId  = $request->request->getString('salesChannelId');
        $salesChannelId  = '' === $salesChannelId ? null : $salesChannelId;

        $effectiveConfig = '' !== $paymentMethodId
            ? $this->paymentProfileResolver->resolveEffectiveConfig($paymentMethodId, $salesChannelId, $context)
            : null;
        $pluginConfig = $this->pluginConfigFactory->create($salesChannelId);

        // The detail page sends the currently entered (possibly unsaved) values directly, so
        // testing reflects what's about to be saved. Any field left empty (still on "inherit",
        // or not sent at all, as from the profile list) falls back to the resolved/global value.
        $merchantId = $request->request->getString('merchantId')
            ?: $effectiveConfig?->getMerchantId() ?: $pluginConfig->getMerchantId();
        $apiKey = $request->request->getString('apiKey')
            ?: $effectiveConfig?->getApiKey() ?: $pluginConfig->getApiKey();
        $apiSecret = $request->request->getString('apiSecret')
            ?: $effectiveConfig?->getApiSecret() ?: $pluginConfig->getApiSecret();

        $technicalName = $effectiveConfig?->getTechnicalName() ?? 'general configuration';

        $result = $this->performTest($merchantId, $apiKey, $apiSecret, $salesChannelId);

        if ('' !== $paymentMethodId) {
            $this->logResult($paymentMethodId, $technicalName, $salesChannelId, $merchantId, $result);
        }

        return new JsonResponse($result);
    }

    #[Route(
        path: '/api/_action/payone-commerce-platform/test-connection/all',
        name: 'api.action.payone_commerce_platform.test_all_payment_methods_connection',
        methods: [ 'POST' ],
    )]
    public function testAllConnections(Context $context): JsonResponse
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('active', true));

        /** @var PaymentProfileCollection $profiles */
        $profiles = $this->paymentProfileRepository->search($criteria, $context)->getEntities();

        // Dedupe the real API call per credential triple, but still log once per profile.
        /** @var array<string, array<string, array<string, array{success: bool, message?: string}>>> $testedCredentials */
        $testedCredentials = [];
        /** @var array<string, array{success: bool, message?: string}> $resultsByProfileId */
        $resultsByProfileId = [];

        foreach ($profiles as $profile) {
            $effectiveConfig = $this->paymentProfileResolver->resolveEffectiveConfig(
                $profile->getPaymentMethodId(),
                $profile->getSalesChannelId(),
                $context,
            );

            if (null === $effectiveConfig) {
                continue;
            }

            $merchantId = $effectiveConfig->getMerchantId();
            $apiKey     = $effectiveConfig->getApiKey();
            $apiSecret  = $effectiveConfig->getApiSecret();

            $result = $testedCredentials[$merchantId][$apiKey][$apiSecret]
                ??= $this->performTest($merchantId, $apiKey, $apiSecret, $profile->getSalesChannelId());

            $this->logResult(
                $profile->getPaymentMethodId(),
                $effectiveConfig->getTechnicalName(),
                $profile->getSalesChannelId(),
                $merchantId,
                $result,
            );

            $resultsByProfileId[$profile->getId()] = $result;
        }

        return new JsonResponse(['results' => $resultsByProfileId]);
    }

    /**
     * @return array{success: bool, message?: string}
     */
    private function performTest(
        string $merchantId,
        string $apiKey,
        string $apiSecret,
        string|null $salesChannelId,
    ): array {
        if ('' === $merchantId || '' === $apiKey || '' === $apiSecret) {
            return [
                'success' => false,
                'message' => 'Merchant ID, API key and API secret must be configured (either on the profile or in'
                    . ' the plugin\'s general configuration).',
            ];
        }

        $transactionMode = $this->pluginConfigFactory->create($salesChannelId)->getTransactionMode();
        $hosts           = CommunicatorConfiguration::getPredefinedHosts();
        $host            = $hosts['live' === $transactionMode ? 'prod' : 'preprod']['url'];

        $client = new AuthenticationApiClient(new CommunicatorConfiguration(
            apiKey: $apiKey,
            apiSecret: $apiSecret,
            host: $host,
        ));

        try {
            $client->getAuthenticationTokens($merchantId);

            return ['success' => true];
        } catch (ApiErrorResponseException $e) {
            $message = ($e->getErrors()[0] ?? null)?->getMessage() ?? $e->getMessage();
        } catch (ApiResponseRetrievalException $e) {
            $message = $e->getMessage();
        }

        return ['success' => false, 'message' => $message];
    }

    /**
     * @param array{success: bool, message?: string} $result
     */
    private function logResult(
        string $paymentMethodId,
        string $technicalName,
        string|null $salesChannelId,
        string $merchantId,
        array $result,
    ): void {
        $context = [
            'payment_method_id' => $paymentMethodId,
            'sales_channel_id'  => $salesChannelId,
            'merchant_id'       => $merchantId,
        ];

        if ($result['success']) {
            $this->payoneCommercePlatformLogger->info(
                \sprintf('Test connection for "%s" succeeded.', $technicalName),
                $context,
            );

            return;
        }

        $this->payoneCommercePlatformLogger->error(
            \sprintf('Test connection for "%s" failed: %s', $technicalName, $result['message'] ?? 'unknown error'),
            $context,
        );
    }
}
