<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Checkout;

use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface CheckoutResponseExpanderInterface
{
    /**
     * Specification:
     * - Does nothing when PayPal is not the selected payment method, the order was not placed,
     *   or the quote already carries a PayPal order id (express checkout).
     * - Creates the PayPal order for the placed order with the return/cancel URLs and locale of
     *   `QuoteTransfer.payment.paypal`; headless checkouts fall back to `PaypalConstants::RETURN_URL`,
     *   `PaypalConstants::CANCEL_URL` and the current request locale.
     * - On success sets an external redirect to the PayPal approve link, whose host must be one of
     *   `PaypalConfig::getApproveUrlHosts()`.
     * - Otherwise marks the checkout response as failed with the configured error message.
     */
    public function expandWithPaypalRedirect(QuoteTransfer $quoteTransfer, CheckoutResponseTransfer $checkoutResponseTransfer): CheckoutResponseTransfer;
}
