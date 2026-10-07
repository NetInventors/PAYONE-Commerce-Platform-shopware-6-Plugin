<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Logging;

use NetInventors\PayoneCommercePlatform\Integration\Security\SensitiveDataSanitizer;
use Psr\Log\LoggerInterface;

final readonly class ApiAudit
{
    public function __construct(
        private LoggerInterface $logger,
        private SensitiveDataSanitizer $sanitizer,
    ) {
    }

    /**
     * @template TRequest of object
     * @template TResult
     * @param TRequest $request
     * @param callable(TRequest): TResult $call
     * @param array<string, mixed> $context
     * @return TResult
     */
    public function call(
        string $operation,
        object $request,
        callable $call,
        array $context = [],
    ): mixed {
        $started = hrtime(true);
        $context += [
            'type'           => str_starts_with($operation, 'aftersales.') ? 'aftersales' : 'api_request',
            'operation'      => $operation,
            'correlation_id' => bin2hex(random_bytes(16)),
        ];

        try {
            $result = $call($request);
            $this->logger->info(
                'PAYONE API request completed.',
                $context + [
                    'duration_ms' => (float) (hrtime(true) - $started) / 1000000.0,
                    'request'     => $this->sanitizer->sanitize($request),
                    'response'    => $this->sanitizer->sanitize($result),
                ],
            );

            return $result;
        } catch (\Throwable $error) {
            $this->logger->error(
                'PAYONE API request failed.',
                $context + [
                    'duration_ms'     => (float) (hrtime(true) - $started) / 1000000.0,
                    'request'         => $this->sanitizer->sanitize($request),
                    'exception_class' => $error::class,
                    'code'            => $error->getCode(),
                ],
            );

            throw $error;
        }
    }
}
