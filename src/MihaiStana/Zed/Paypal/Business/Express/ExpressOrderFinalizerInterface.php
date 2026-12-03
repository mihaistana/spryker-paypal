<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;

interface ExpressOrderFinalizerInterface
{
    /**
     * Specification:
     * - Runs after the sales order of an express checkout is saved.
     * - Reads the PayPal order first: it must be `APPROVED` and its `custom_id` must be the quote uuid, so a headless
     *   client cannot pay with an order approved for another cart. Otherwise nothing is patched.
     * - Patches the approved PayPal order with the final totals (shipping included), items, shipping address
     *   and the order reference as `invoice_id` and `custom_id`.
     * - Stores the payment as `created`, or as `create_failed` when the patch fails, so it is never captured
     *   with the cart amount and the OMS cancels the order.
     * - Stores the approve page as approve URL: PayPal may ask the buyer to confirm the changed amount again
     *   (`PAYER_ACTION_REQUIRED`, e.g. Pay Later), and `/paypal/return` sends the buyer there.
     */
    public function finalizeExpressOrder(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): PaypalOrderResponseTransfer;
}
