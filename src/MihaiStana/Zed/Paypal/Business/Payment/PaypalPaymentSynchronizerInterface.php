<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;

interface PaypalPaymentSynchronizerInterface
{
    /**
     * Specification:
     * - Fetches the PayPal order of the payment and updates the payment status from it.
     * - Completes (captures or authorizes) orders that the buyer approved but that were not completed yet,
     *   e.g. because the buyer closed the browser before returning to the shop.
     * - Records a `sync` transaction only when the status changed.
     * - Returns the payment, or null when it does not exist.
     */
    public function synchronizePayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer;
}
