<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\RefundTransfer;

interface PaymentRefunderInterface
{
    /**
     * Specification:
     * - Requires `RefundTransfer.fkSalesOrder` and `RefundTransfer.amount` (as calculated by `RefundFacade::calculateRefund()`).
     * - Refunds the amount on the PayPal capture of the order; partial refunds are supported.
     * - Uses an idempotency key derived from the capture, the refunded order items and the amount,
     *   so retrying the OMS command for the same items does not refund twice.
     * - On success updates the refunded amount, sets status `refunded` or `partially_refunded`
     *   and persists the refund via `RefundFacade::saveRefund()`.
     */
    public function refundPayment(RefundTransfer $refundTransfer): PaypalTransactionResponseTransfer;
}
