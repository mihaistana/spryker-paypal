<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;

interface AuthorizationCapturerInterface
{
    /**
     * Specification:
     * - Captures the full authorized amount of the payment (`final_capture: true`).
     * - Idempotent: returns success without an API call when the payment is already captured.
     * - Sets status `captured` or `capture_pending`; a PayPal 422 sets `capture_failed`;
     *   transport errors leave the status unchanged so the OMS command can be retried.
     */
    public function captureAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer;
}
