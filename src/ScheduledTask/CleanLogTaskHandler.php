<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\ScheduledTask;

use NetInventors\PayoneCommercePlatform\Core\Content\Log\PayoneCommercePlatformLogCollection;
use NetInventors\PayoneCommercePlatform\Struct\PluginConfigStructInterface;
use Psr\Log\LoggerInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskCollection;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: CleanLogTask::class)]
final class CleanLogTaskHandler extends ScheduledTaskHandler
{
    /**
     * @param EntityRepository<ScheduledTaskCollection> $scheduledTaskRepository
     * @param EntityRepository<PayoneCommercePlatformLogCollection> $logRepository
     */
    public function __construct(
        EntityRepository $scheduledTaskRepository,
        private readonly EntityRepository $logRepository,
        private readonly PluginConfigStructInterface $pluginConfig,
        LoggerInterface $exceptionLogger,
    ) {
        parent::__construct($scheduledTaskRepository, $exceptionLogger);
    }

    #[\Override]
    public function run(): void
    {
        if (!$this->pluginConfig->isActive()) {
            $this->exceptionLogger->info('PayoneCommercePlatform: log cleanup skipped, plugin is inactive');

            return;
        }
        $days = $this->pluginConfig->getKeepLogsDays();

        if (null === $days) {
            $this->exceptionLogger->info('PayoneCommercePlatform: log cleanup is disabled ("Forever"), skipping');

            return;
        }
        $thresholdDate = new \DateTimeImmutable(sprintf('-%d days', $days));
        $context       = Context::createCLIContext();
        /** @var Criteria<string> $criteria */
        $criteria = new Criteria();
        $criteria->addFilter(
            new RangeFilter(
                'createdAt',
                ['lt' => $thresholdDate->format(Defaults::STORAGE_DATE_TIME_FORMAT)],
            ),
        );
        $criteria->setLimit(1000);
        $criteria->setTotalCountMode(Criteria::TOTAL_COUNT_MODE_NONE);
        $deadline = hrtime(true) + 15000000000;
        $deleted  = 0;

        try {
            do {
                $ids = $this->logRepository->searchIds($criteria, $context)->getIds();

                if (!$ids) {
                    break;
                }
                $this->logRepository->delete(
                    array_map(static fn (string $id): array => ['id' => $id], $ids),
                    $context,
                );
                $deleted += count($ids);
            } while (1000 === count($ids) && hrtime(true) < $deadline);
        } catch (\Throwable $error) {
            $this->exceptionLogger->error(
                'PAYONE log cleanup failed.',
                ['exception_class' => $error::class, 'deleted' => $deleted],
            );

            return;
        }
        $this->exceptionLogger->info('PAYONE log cleanup completed.', ['deleted' => $deleted, 'days' => $days]);
    }
}
