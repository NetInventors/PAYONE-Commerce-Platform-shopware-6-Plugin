<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\ScheduledTask;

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

        $criteria = new Criteria();
        $criteria->addFilter(
            new RangeFilter('createdAt', ['lt' => $thresholdDate->format(Defaults::STORAGE_DATE_TIME_FORMAT)]),
        );

        try {
            $searchResult = $this->logRepository->searchIds($criteria, $context);
        } catch (\Throwable $e) {
            $this->exceptionLogger->error('PayoneCommercePlatform: failed to search log entries for cleanup', [
                'error' => $e->getMessage(),
                'days'  => $days,
            ]);

            return;
        }

        if (0 >= $searchResult->getTotal()) {
            $this->exceptionLogger->info('PayoneCommercePlatform: log cleanup found no entries older than threshold', [
                'days' => $days,
            ]);

            return;
        }

        /** @var list<string> $ids */
        $ids = $searchResult->getIds();

        $deletePayload = [];

        foreach ($ids as $id) {
            $deletePayload[] = ['id' => $id];
        }

        try {
            $this->logRepository->delete($deletePayload, $context);
        } catch (\Throwable $e) {
            $this->exceptionLogger->error('PayoneCommercePlatform: failed to delete log entries during cleanup', [
                'error' => $e->getMessage(),
                'count' => $searchResult->getTotal(),
                'days'  => $days,
            ]);

            return;
        }

        $this->exceptionLogger->info('PayoneCommercePlatform: log cleanup completed', [
            'deleted' => $searchResult->getTotal(),
            'days'    => $days,
        ]);
    }
}
