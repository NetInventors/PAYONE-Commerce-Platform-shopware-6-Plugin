<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Installer;

use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodInterface;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistry;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistryFactory;
use NetInventors\Shopware6PluginInstaller\InstallerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Plugin\Context\ActivateContext;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\ContainerInterface;

final readonly class PaymentMethodInstaller implements InstallerInterface
{
    private EntityRepository $paymentMethodRepository;

    private EntityRepository $salesChannelRepository;

    private EntityRepository $salesChannelPaymentMethodRepository;

    private EntityRepository $paymentProfileRepository;

    private PcpPaymentMethodRegistry $paymentMethodRegistry;

    public function __construct(
        private ContainerInterface $container,
        private string $directory,
        private string $fallbackIsoCode,
    ) {
        /** @var EntityRepository $paymentMethodRepository */
        $paymentMethodRepository = $this->container->get('payment_method.repository');

        /** @var EntityRepository $salesChannelRepository */
        $salesChannelRepository = $this->container->get('sales_channel.repository');

        /** @var EntityRepository $salesChannelPaymentMethodRepository */
        $salesChannelPaymentMethodRepository = $this->container->get('sales_channel_payment_method.repository');

        /** @var EntityRepository $paymentProfileRepository */
        $paymentProfileRepository = $this->container->get('payone_commerce_platform_payment_profile.repository');

        $this->paymentMethodRepository             = $paymentMethodRepository;
        $this->salesChannelRepository              = $salesChannelRepository;
        $this->salesChannelPaymentMethodRepository = $salesChannelPaymentMethodRepository;
        $this->paymentProfileRepository            = $paymentProfileRepository;
        $this->paymentMethodRegistry               = PcpPaymentMethodRegistryFactory::create($this->directory);
    }

    #[\Override]
    public function install(InstallContext $installContext): void
    {
        $this->upsertPaymentMethods($installContext);
        $this->enableForAllSalesChannels($installContext->getContext());
        $this->seedDefaultPaymentProfiles($installContext->getContext());
    }

    #[\Override]
    public function postInstall(InstallContext $installContext): void
    {
    }

    #[\Override]
    public function activate(ActivateContext $activateContext): void
    {
    }

    public function upsertPaymentMethods(InstallContext $context): void
    {
        $payloads = [];

        foreach ($this->paymentMethodRegistry as $paymentMethod) {
            $translations = $paymentMethod->getTranslations();

            $payloads[] = [
                'id'                => $paymentMethod::getId(),
                'technicalName'     => $paymentMethod::getTechnicalName(),
                'handlerIdentifier' => $paymentMethod->getPaymentHandlerClassName(),
                'name'              => $translations[$this->fallbackIsoCode]['name'],
                'description'       => $translations[$this->fallbackIsoCode]['description'],
                'position'          => $paymentMethod->getPosition(),
                'translations'      => $translations,
            ];
        }

        if ([] !== $payloads) {
            $this->paymentMethodRepository->upsert($payloads, $context->getContext());
        }
    }

    private function enableForAllSalesChannels(Context $context): void
    {
        $salesChannelIds = $this->salesChannelRepository->searchIds(new Criteria(), $context)->getIds();

        $payloads = [];

        foreach ($this->paymentMethodRegistry as $paymentMethod) {
            foreach ($salesChannelIds as $salesChannelId) {
                $payloads[] = [
                    'salesChannelId'  => $salesChannelId,
                    'paymentMethodId' => $paymentMethod::getId(),
                ];
            }
        }

        if ([] !== $payloads) {
            $this->salesChannelPaymentMethodRepository->upsert($payloads, $context);
        }
    }

    /**
     * Creates a global (sales-channel-independent) payment profile for every payment method that doesn't already
     * have one, seeded with that method's `getDefaultExtraConfig()`. Without this, `PaymentProfileResolver` has
     * nothing to resolve at all for a freshly installed payment method — every other field defaults via
     * `PaymentProfileDefinition::getDefaults()`, so only the identifying fields and `extraConfig` need setting here.
     * Never touches a profile that already exists, so a merchant's own edits (or a channel-specific override) are
     * never overwritten by a reinstall.
     */
    private function seedDefaultPaymentProfiles(Context $context): void
    {
        $payloads = [];

        foreach ($this->paymentMethodRegistry as $paymentMethod) {
            if ($this->hasGlobalPaymentProfile($paymentMethod, $context)) {
                continue;
            }

            $payloads[] = [
                'id'              => Uuid::randomHex(),
                'paymentMethodId' => $paymentMethod::getId(),
                'salesChannelId'  => null,
                'technicalName'   => $paymentMethod::getTechnicalName(),
                'extraConfig'     => $paymentMethod->getDefaultExtraConfig(),
            ];
        }

        if ([] !== $payloads) {
            $this->paymentProfileRepository->create($payloads, $context);
        }
    }

    private function hasGlobalPaymentProfile(PcpPaymentMethodInterface $paymentMethod, Context $context): bool
    {
        $criteria = new Criteria();

        $criteria->addFilter(new EqualsFilter('paymentMethodId', $paymentMethod::getId()));
        $criteria->addFilter(new EqualsFilter('salesChannelId', null));

        return 0 !== $this->paymentProfileRepository->search($criteria, $context)->getTotal();
    }
}
