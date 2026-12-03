<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Http;

use Generated\Shared\Transfer\PaypalApiRequestTransfer;
use Generated\Shared\Transfer\PaypalApiResponseTransfer;

interface PaypalHttpClientInterface
{
    /**
     * Specification:
     * - Sends an authenticated request to the PayPal REST API.
     * - Retries once with a fresh access token when PayPal answers 401.
     * - Never throws: transport and API errors are returned in `PaypalApiResponseTransfer.error`.
     */
    public function send(PaypalApiRequestTransfer $paypalApiRequestTransfer): PaypalApiResponseTransfer;
}
