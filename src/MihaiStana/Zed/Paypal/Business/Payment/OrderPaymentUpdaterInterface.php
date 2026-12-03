<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\UpdateOrderPaymentRequestTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentResponseTransfer;

interface OrderPaymentUpdaterInterface
{
    /**
     * Specification:
     * - Returns true when `paymentIdentifier` is set and `dataPayload` contains `provider: Paypal`,
     *   either at top level or in one of its entries.
     */
    public function isApplicable(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): bool;

    /**
     * Specification:
     * - Completes the PayPal order identified by `paymentIdentifier` (the `token` PayPal appended to the return URL).
     * - Returns `isSuccessful: false` only when no payment exists for the PayPal order.
     * - Otherwise returns `isSuccessful: true` and reports the outcome in `dataPayload`:
     *   `paymentStatus` (`completed`, `declined` or `failed`), `orderReference`, and for `declined` the `approveUrl`
     *   to send the buyer back to PayPal, for `failed` the PayPal `errorName`.
     */
    public function updateOrderPayment(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): UpdateOrderPaymentResponseTransfer;
}
