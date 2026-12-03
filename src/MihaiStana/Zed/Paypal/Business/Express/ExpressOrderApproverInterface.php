<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;

interface ExpressOrderApproverInterface
{
    /**
     * Specification:
     * - Accepts the PayPal order id from the JS SDK `onApprove` callback.
     * - Requires the order to belong to the quote, never trusting the browser alone: the id matches
     *   `QuoteTransfer.payment.paypal.expressOrderId` (Yves session) or the order's `custom_id` is the quote uuid
     *   (headless carts).
     * - Reads the order from PayPal; requires status `APPROVED`, the quote currency and a shipping address.
     * - Returns the quote expanded with customer, addresses and payment.
     */
    public function approveExpressOrder(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer;
}
