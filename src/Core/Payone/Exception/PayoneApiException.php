<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Exception;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\ApiErrorDto;

class PayoneApiException extends PayoneException
{
    /** @param list<ApiErrorDto> $errors */
    public function __construct(
        string $message,
        private readonly int $statusCode,
        private readonly string $uri,
        private readonly string $httpMethod,
        private readonly array $errors = [],
        \Throwable|null $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getHttpMethod(): string
    {
        return $this->httpMethod;
    }

    /** @return list<ApiErrorDto> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
