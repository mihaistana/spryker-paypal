<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Logger;

use Generated\Shared\Transfer\PaypalApiRequestTransfer;
use Generated\Shared\Transfer\PaypalApiResponseTransfer;
use Spryker\Shared\Log\LoggerTrait;

class ApiLogger implements ApiLoggerInterface
{
    use LoggerTrait;

    protected const string MESSAGE_API_CALL = 'PayPal API call';

    protected const string MESSAGE_AUTHENTICATION_FAILURE = 'PayPal API authentication failed';

    public function __construct(protected SensitiveDataMaskerInterface $sensitiveDataMasker)
    {
    }

    public function logApiCall(
        PaypalApiRequestTransfer $paypalApiRequestTransfer,
        PaypalApiResponseTransfer $paypalApiResponseTransfer,
        float $durationMs,
    ): void {
        // `request` and `response` are reserved context keys: Spryker's log processors expect HTTP objects there.
        $context = [
            'method' => $paypalApiRequestTransfer->getMethod(),
            'path' => $paypalApiRequestTransfer->getPath(),
            'requestId' => $paypalApiRequestTransfer->getRequestId(),
            'httpStatusCode' => $paypalApiResponseTransfer->getHttpStatusCode(),
            'durationMs' => round($durationMs, 1),
            'requestBody' => $this->sensitiveDataMasker->mask($paypalApiRequestTransfer->getBody()),
            'responseBody' => $this->sensitiveDataMasker->mask($paypalApiResponseTransfer->getBody()),
        ];

        $paypalApiErrorTransfer = $paypalApiResponseTransfer->getError();

        if ($paypalApiResponseTransfer->getIsSuccessful() || $paypalApiErrorTransfer === null) {
            $this->getLogger()->info(static::MESSAGE_API_CALL, $context);

            return;
        }

        $context['error'] = [
            'name' => $paypalApiErrorTransfer->getName(),
            'message' => $paypalApiErrorTransfer->getMessage(),
            'debugId' => $paypalApiErrorTransfer->getDebugId(),
            'issues' => $paypalApiErrorTransfer->getIssues(),
        ];

        $this->getLogger()->warning(static::MESSAGE_API_CALL, $context);
    }

    public function logAuthenticationFailure(int $httpStatusCode, string $message): void
    {
        $this->getLogger()->error(static::MESSAGE_AUTHENTICATION_FAILURE, [
            'httpStatusCode' => $httpStatusCode,
            'message' => $message,
        ]);
    }
}
