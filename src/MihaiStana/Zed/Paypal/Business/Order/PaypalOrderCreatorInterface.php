<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Order;

use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;

interface PaypalOrderCreatorInterface
{
    /**
     * Specification:
     * - Builds the PayPal order from the quote and sends it to PayPal.
     * - Uses an idempotency key derived from order reference, amount and currency, so a retried
     *   request for the same order does not create a second PayPal order.
     * - When `idSalesOrder` is set, stores the PayPal order id on the payment and records the API transaction.
     */
    public function createOrder(PaypalCreateOrderRequestTransfer $paypalCreateOrderRequestTransfer): PaypalOrderResponseTransfer;
}
