<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;

interface PaymentSaverInterface
{
    /**
     * Specification:
     * - Does nothing when the quote payment is not the PayPal payment method.
     * - Creates the payment for the placed order with status `new`, the configured intent,
     *   the quote currency and price to pay.
     * - Keeps a PayPal order id that is already on the quote (express checkout).
     */
    public function saveOrderPayment(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): void;
}
