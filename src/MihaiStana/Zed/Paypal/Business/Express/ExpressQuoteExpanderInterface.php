<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface ExpressQuoteExpanderInterface
{
    /**
     * Specification:
     * - Expands the quote with the data of an approved PayPal Express order, so the checkout can continue
     *   at the shipment step.
     * - Guest or missing customer: replaced by a guest customer with the PayPal payer's email and name.
     *   Logged-in customers are kept.
     * - Sets the PayPal shipping address on the quote and every item shipment, and as billing address.
     * - Selects PayPal as payment and links the approved PayPal order.
     */
    public function expandWithApprovedOrder(QuoteTransfer $quoteTransfer, PaypalOrderResponseTransfer $paypalOrderResponseTransfer): QuoteTransfer;
}
