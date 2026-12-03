<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;

interface PaypalOrderCompleterInterface
{
    /**
     * Specification:
     * - Captures (intent CAPTURE) or authorizes (intent AUTHORIZE) the approved PayPal order of the payment.
     * - Idempotent: when the payment is already completed no API call is made; when PayPal reports the order
     *   as already captured/authorized the payment is synchronized from the order details.
     * - `INSTRUMENT_DECLINED`, `ORDER_NOT_APPROVED`, `PAYER_ACTION_REQUIRED` and transport errors leave the payment
     *   status unchanged so the buyer can retry; other PayPal 422 errors mark the payment as failed.
     */
    public function completeOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer;
}
