<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Logging;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\ApiErrorDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneApiException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneCommunicationException;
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
                    'duration_ms' => $this->duration($started),
                    'request'     => $this->sanitize($request),
                    'response'    => $this->sanitize($result),
                ],
            );

            return $result;
        } catch (\Throwable $error) {
            $this->logger->error(
                'PAYONE API request failed.',
                $context + [
                    'duration_ms' => $this->duration($started),
                    'request'     => $this->sanitize($request),
                ] + $this->exceptionContext($error),
            );

            throw $error;
        }
    }

    private function duration(int $started): float
    {
        return (float) (hrtime(true) - $started) / 1000000.0;
    }

    /**
     * @return array<string, mixed>
     */
    private function exceptionContext(\Throwable $error): array
    {
        $context = [
            'exception_class'   => $error::class,
            'exception_message' => $this->sanitize($error->getMessage()),
            'code'              => $error->getCode(),
        ];

        if ($error instanceof PayoneApiException) {
            $context += [
                'status_code' => $error->getStatusCode(),
                'http_method' => $error->getHttpMethod(),
                'uri'         => $this->sanitize($error->getUri()),
                'api_errors'  => array_map(
                    fn (ApiErrorDto $apiError): array => [
                        'error_code'       => $apiError->errorCode,
                        'category'         => $apiError->category,
                        'http_status_code' => $apiError->httpStatusCode,
                        'id'               => $apiError->id,
                        'message'          => $this->sanitize($apiError->message),
                        'property_name'    => $apiError->propertyName,
                    ],
                    $error->getErrors(),
                ),
            ];
        } elseif ($error instanceof PayoneCommunicationException) {
            $context += [
                'status_code' => $error->getStatusCode(),
                'http_method' => $error->getHttpMethod(),
                'uri'         => $this->sanitize($error->getUri()),
            ];
        }

        return $context;
    }

    /** @return array<array-key, mixed>|scalar|null */
    private function sanitize(mixed $value): array|string|int|float|bool|null
    {
        try {
            return $this->sanitizer->sanitize($value);
        } catch (\Throwable $error) {
            return [
                'logging_error' => $error::class,
            ];
        }
    }
}
