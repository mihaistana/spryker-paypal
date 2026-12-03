<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Order;

use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;

interface PaypalOrderRequestBuilderInterface
{
    /**
     * Specification:
     * - Builds a PayPal order request from the quote in `PaypalCreateOrderRequestTransfer`.
     * - Amounts, currency and locale come from the quote and the request, never from hardcoded values.
     * - The amount breakdown always adds up to the quote's price to pay: rounding and discount
     *   differences are sent as `discount` (negative difference) or `handling` (positive difference).
     */
    public function build(PaypalCreateOrderRequestTransfer $paypalCreateOrderRequestTransfer): PaypalOrderRequestTransfer;
}
