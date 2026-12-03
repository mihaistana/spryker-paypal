<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Logger;

use Generated\Shared\Transfer\PaypalApiRequestTransfer;
use Generated\Shared\Transfer\PaypalApiResponseTransfer;

interface ApiLoggerInterface
{
    public function logApiCall(
        PaypalApiRequestTransfer $paypalApiRequestTransfer,
        PaypalApiResponseTransfer $paypalApiResponseTransfer,
        float $durationMs,
    ): void;

    public function logAuthenticationFailure(int $httpStatusCode, string $message): void;
}
