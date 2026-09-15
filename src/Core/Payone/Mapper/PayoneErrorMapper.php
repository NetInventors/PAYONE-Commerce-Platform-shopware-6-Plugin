<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Mapper;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\ApiErrorDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneApiException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneCommunicationException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneConflictException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneNotFoundException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayonePaymentRejectedException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneUnauthorizedException;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneValidationException;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;

final readonly class PayoneErrorMapper
{
    public function map(
        ApiErrorResponseException|ApiResponseRetrievalException $exception,
    ): PayoneException {
        if ($exception instanceof ApiResponseRetrievalException) {
            return new PayoneCommunicationException(
                $exception->getMessage(),
                $exception->getStatusCode(),
                $exception->getUri(),
                $exception->getHttpMethod(),
                $exception,
            );
        }

        $errors = [];
        foreach ($exception->getErrors() as $error) {
            $errors[] = new ApiErrorDto(
                $error->getErrorCode(),
                $error->getCategory(),
                $error->getHttpStatusCode(),
                $error->getId(),
                $error->getMessage(),
                $error->getPropertyName(),
            );
        }
        $firstError = $errors[0] ?? null;
        $message    = $firstError?->message ?? $exception->getMessage();
        $arguments  = [
            $message,
            $exception->getStatusCode(),
            $exception->getUri(),
            $exception->getHttpMethod(),
            $errors,
            $exception,
        ];

        return match ($exception->getStatusCode()) {
            400, 422 => new PayoneValidationException(...$arguments),
            401, 403 => new PayoneUnauthorizedException(...$arguments),
            404     => new PayoneNotFoundException(...$arguments),
            409     => new PayoneConflictException(...$arguments),
            402     => new PayonePaymentRejectedException(...$arguments),
            default => new PayoneApiException(...$arguments),
        };
    }
}
