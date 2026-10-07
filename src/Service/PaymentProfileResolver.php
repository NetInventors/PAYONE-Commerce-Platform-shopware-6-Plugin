<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Service;

use NetInventors\PayoneCommercePlatform\Core\Content\PaymentProfile\PaymentProfileCollection;
use NetInventors\PayoneCommercePlatform\Core\Content\PaymentProfile\PaymentProfileEntity;
use NetInventors\PayoneCommercePlatform\Enum\PaymentProfileFieldValue;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistry;
use NetInventors\PayoneCommercePlatform\Serializer\Normalizer\ApplePayExtraConfigDenormalizer;
use NetInventors\PayoneCommercePlatform\Serializer\Normalizer\CardExtraConfigDenormalizer;
use NetInventors\PayoneCommercePlatform\Serializer\Normalizer\DebitExtraConfigDenormalizer;
use NetInventors\PayoneCommercePlatform\Serializer\Normalizer\GooglePayExtraConfigDenormalizer;
use NetInventors\PayoneCommercePlatform\Serializer\Normalizer\PayPalV2ExtraConfigDenormalizer;
use NetInventors\PayoneCommercePlatform\Serializer\Normalizer\WeroExtraConfigDenormalizer;
use NetInventors\PayoneCommercePlatform\Struct\PaymentProfileConfigStruct;
use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Symfony\Component\Serializer\Serializer;

final class PaymentProfileResolver
{
    private readonly Serializer $extraConfigSerializer;

    /**
     * @param EntityRepository<PaymentProfileCollection> $paymentProfileRepository
     */
    public function __construct(
        private readonly EntityRepository $paymentProfileRepository,
        private readonly PluginConfigFactory $pluginConfigFactory,
        private readonly PcpPaymentMethodRegistry $paymentMethodRegistry,
    ) {
        $this->extraConfigSerializer = new Serializer(
            [
                new ApplePayExtraConfigDenormalizer(),
                new CardExtraConfigDenormalizer(),
                new DebitExtraConfigDenormalizer(),
                new GooglePayExtraConfigDenormalizer(),
                new PayPalV2ExtraConfigDenormalizer(),
                new WeroExtraConfigDenormalizer(),
            ],
        );
    }

    /**
     * Resolves the profile that applies to the given payment method in the given sales channel: a
     * sales-channel-specific profile takes precedence, falling back to the global (salesChannelId = null) profile.
     */
    public function resolveProfile(
        string $paymentMethodId,
        string|null $salesChannelId,
        Context $context,
    ): PaymentProfileEntity|null {
        if (null !== $salesChannelId) {
            $specificProfile = $this->findProfile(
                $paymentMethodId,
                $salesChannelId,
                $context,
            );

            if (null !== $specificProfile) {
                return $specificProfile;
            }
        }

        return $this->findProfile(
            $paymentMethodId,
            null,
            $context,
        );
    }

    /**
     * Resolves the fully effective configuration for the given payment method in the given sales channel,
     * merging every "inherit" field on the resolved profile with the plugin's general configuration.
     * Returns null if no profile (neither channel-specific nor global) exists for the payment method.
     */
    public function resolveEffectiveConfig(
        string $paymentMethodId,
        string|null $salesChannelId,
        Context $context,
    ): PaymentProfileConfigStruct|null {
        $profile = $this->resolveProfile(
            $paymentMethodId,
            $salesChannelId,
            $context,
        );

        if (null === $profile) {
            return null;
        }
        $pluginConfig = $this->pluginConfigFactory->create($salesChannelId);

        return new PaymentProfileConfigStruct(
            $profile->getTechnicalName(),
            $profile->isActive(),
            $this->resolveValue($profile->getAuthorizationMethod(), $pluginConfig->getAuthorizationMethod()),
            $profile->getProvideNarrativeText(),
            $this->resolveValue($profile->getMerchantId(), $pluginConfig->getMerchantId()),
            $this->resolveValue($profile->getApiKey(), $pluginConfig->getApiKey()),
            $this->resolveValue($profile->getApiSecret(), $pluginConfig->getApiSecret()),
            $this->resolveValue($profile->getTestApiKey(), $pluginConfig->getTestApiKey()),
            $this->resolveValue($profile->getTestApiSecret(), $pluginConfig->getTestApiSecret()),
            $this->resolveValue($profile->getStatusAppointed(), $pluginConfig->getStatusAppointed()),
            $this->resolveValue($profile->getStatusCapture(), $pluginConfig->getStatusCapture()),
            $this->resolveValue($profile->getStatusPartialCapture(), $pluginConfig->getStatusPartialCapture()),
            $this->resolveValue($profile->getStatusPaid(), $pluginConfig->getStatusPaid()),
            $this->resolveValue($profile->getStatusUnderpaid(), $pluginConfig->getStatusUnderpaid()),
            $this->resolveValue($profile->getStatusCancelation(), $pluginConfig->getStatusCancelation()),
            $this->resolveValue($profile->getStatusRefund(), $pluginConfig->getStatusRefund()),
            $this->resolveValue($profile->getStatusPartialRefund(), $pluginConfig->getStatusPartialRefund()),
            $this->resolveValue($profile->getStatusDebit(), $pluginConfig->getStatusDebit()),
            $this->resolveValue($profile->getStatusReminder(), $pluginConfig->getStatusReminder()),
            $this->resolveValue($profile->getStatusVauthorization(), $pluginConfig->getStatusVauthorization()),
            $this->resolveValue($profile->getStatusVsettlement(), $pluginConfig->getStatusVsettlement()),
            $this->resolveValue($profile->getStatusTransfer(), $pluginConfig->getStatusTransfer()),
            $this->resolveValue($profile->getStatusInvoice(), $pluginConfig->getStatusInvoice()),
            $this->resolveValue($profile->getStatusFailed(), $pluginConfig->getStatusFailed()),
            $this->hydrateExtraConfig($profile),
        );
    }

    private function hydrateExtraConfig(PaymentProfileEntity $profile): PcpExtraConfigInterface|null
    {
        $paymentMethod    = $this->paymentMethodRegistry->getByTechnicalName($profile->getTechnicalName());
        $extraConfigClass = $paymentMethod?->getExtraConfigClass();

        if (null === $extraConfigClass) {
            return null;
        }
        /** @var PcpExtraConfigInterface $extraConfig */
        $extraConfig = $this->extraConfigSerializer->denormalize($profile->getExtraConfig() ?? [], $extraConfigClass);

        return $extraConfig;
    }

    private function findProfile(
        string $paymentMethodId,
        string|null $salesChannelId,
        Context $context,
    ): PaymentProfileEntity|null {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('paymentMethodId', $paymentMethodId));
        $criteria->addFilter(new EqualsFilter('salesChannelId', $salesChannelId));
        $criteria->setLimit(1);
        /** @var PaymentProfileEntity|null $profile */
        $profile = $this->paymentProfileRepository->search($criteria, $context)->getEntities()->first();

        return $profile;
    }

    private function resolveValue(string $profileValue, string $pluginConfigValue): string
    {
        return PaymentProfileFieldValue::Inherit->value === $profileValue ? $pluginConfigValue : $profileValue;
    }
}
