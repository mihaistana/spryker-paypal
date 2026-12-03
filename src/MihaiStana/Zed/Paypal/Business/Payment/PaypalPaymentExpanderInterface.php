<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;

interface PaypalPaymentExpanderInterface
{
    /**
     * Specification:
     * - Copies PayPal order id, status, authorization, capture and payer ids onto the payment.
     * - Resolves the module payment status and sets the captured amount when the capture completed.
     * - Never clears ids that PayPal did not return.
     */
    public function expandWithPaypalOrderResponse(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
    ): PaypalPaymentTransfer;
}
