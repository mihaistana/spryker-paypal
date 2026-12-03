<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Auth;

interface AccessTokenProviderInterface
{
    /**
     * Specification:
     * - Returns a valid OAuth access token, from the storage cache when possible.
     * - Returns null when PayPal rejects the credentials or is unreachable.
     */
    public function getAccessToken(): ?string;

    /**
     * Specification:
     * - Removes the cached token, e.g. after PayPal answered 401 for it.
     */
    public function invalidateAccessToken(): void;
}
