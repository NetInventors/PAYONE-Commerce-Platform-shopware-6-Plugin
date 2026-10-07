<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class StorefrontGuard
{
    public function token(
        Request $request,
        string $channel,
        string $method,
    ): string {
        $session = $request->getSession();
        $key     = 'pcp_csrf_' . $channel . '_' . $method;
        /** @var mixed $token */
        $token = $session->get($key);

        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = bin2hex(random_bytes(32));
            $session->set($key, $token);
        }

        return $token;
    }

    public function verify(
        Request $request,
        string $channel,
        string $method,
        string|null $provided = null,
    ): void {
        $expected = $request->hasSession() ? $request->getSession()->get('pcp_csrf_' . $channel . '_' . $method) : null;
        $provided ??= $request->headers->get('x-pcp-csrf');

        if (!is_string($expected) || !is_string($provided) || !hash_equals($expected, $provided)) {
            throw new AccessDeniedHttpException('Invalid payment request.');
        }

        if ('cross-site' === $request->headers->get('sec-fetch-site')) {
            throw new AccessDeniedHttpException('Cross-site payment request.');
        }
        $origin = $request->headers->get('origin');

        if (null !== $origin && '' !== $origin && rtrim($origin, '/') !== $request->getSchemeAndHttpHost()) {
            throw new AccessDeniedHttpException('Invalid payment origin.');
        }
    }
}
