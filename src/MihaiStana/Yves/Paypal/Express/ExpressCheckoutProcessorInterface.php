<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Express;

use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;

interface ExpressCheckoutProcessorInterface
{
    /**
     * Specification:
     * - Creates the PayPal order for the cart in the session and remembers its id on the quote
     *   (`payment.paypal.expressOrderId`), the only id `approveOrder()` accepts.
     */
    public function createOrder(): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - Verifies the approved PayPal order in Zed and stores the expanded quote (customer, addresses, PayPal
     *   payment with return URL and locale) in the session.
     */
    public function approveOrder(string $paypalOrderId): PaypalExpressApprovalResponseTransfer;
}
