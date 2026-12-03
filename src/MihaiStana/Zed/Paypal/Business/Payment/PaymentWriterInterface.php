<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;

interface PaymentWriterInterface
{
    /**
     * Specification:
     * - Saves the payment and, when given, its API transaction in one database transaction.
     * - Links the transaction to the saved payment.
     */
    public function savePayment(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        ?PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer = null,
    ): PaypalPaymentTransfer;
}
