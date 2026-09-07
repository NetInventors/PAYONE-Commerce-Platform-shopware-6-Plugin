<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Installer;

use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistry;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistryFactory;
use NetInventors\Shopware6PluginInstaller\UninstallerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\Plugin\Context\DeactivateContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Symfony\Component\DependencyInjection\ContainerInterface;

final readonly class PaymentMethodUninstaller implements UninstallerInterface
{
    private EntityRepository $paymentMethodRepository;

    private PcpPaymentMethodRegistry $paymentMethodRegistry;

    public function __construct(
        private ContainerInterface $container,
        private string $directory,
    ) {
        /** @var EntityRepository $paymentMethodRepository */
        $paymentMethodRepository = $this->container->get('payment_method.repository');

        $this->paymentMethodRepository = $paymentMethodRepository;
        $this->paymentMethodRegistry   = PcpPaymentMethodRegistryFactory::create($this->directory);
    }

    #[\Override]
    public function uninstall(UninstallContext $uninstallContext): void
    {
        $this->deactivateAll($uninstallContext->getContext());
    }

    #[\Override]
    public function deactivate(DeactivateContext $deactivateContext): void
    {
    }

    private function deactivateAll(Context $context): void
    {
        $ids = [];

        foreach ($this->paymentMethodRegistry as $paymentMethod) {
            $ids[] = $paymentMethod::getId();
        }

        if ([] === $ids) {
            return;
        }

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsAnyFilter('id', $ids));

        /** @var list<string> $existingIds */
        $existingIds = $this->paymentMethodRepository->searchIds($criteria, $context)->getIds();

        if ([] === $existingIds) {
            return;
        }

        $payloads = [];

        foreach ($existingIds as $id) {
            $payloads[] = [ 'id' => $id, 'active' => false ];
        }

        $this->paymentMethodRepository->update($payloads, $context);
    }
}
