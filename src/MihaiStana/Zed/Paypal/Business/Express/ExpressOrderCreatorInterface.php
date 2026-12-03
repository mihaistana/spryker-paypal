<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface ExpressOrderCreatorInterface
{
    /**
     * Specification:
     * - Creates a PayPal order from the cart for the JS SDK buttons; no sales order exists yet.
     * - The buyer selects the shipping address on PayPal (`GET_FROM_FILE`) and confirms in the shop (`CONTINUE`).
     * - Fails with `EMPTY_CART` when the quote has no items or totals.
     */
    public function createExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer;
}
