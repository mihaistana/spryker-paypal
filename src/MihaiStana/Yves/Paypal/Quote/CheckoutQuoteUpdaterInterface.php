<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Quote;

interface CheckoutQuoteUpdaterInterface
{
    /**
     * Specification:
     * - Applies when the buyer returns from PayPal with a completed payment.
     * - Returns `true` when the quote belongs to the paid order, `false` otherwise (e.g. another browser session).
     * - Removes the quote errors of earlier failed place-order attempts: the checkout success step only runs
     *   for quotes without errors and would otherwise send the buyer to the home page with a full cart.
     */
    public function prepareForSuccessStep(?string $orderReference): bool;

    /**
     * Specification:
     * - Detaches the quote from an order whose PayPal payment was cancelled or failed, so the buyer can check out again.
     * - Only applies to quotes paid with PayPal; with `$orderReference` given, only when it matches the quote's order.
     * - Unsets `orderReference` and `isOrderPlacedSuccessfully`, removes the quote errors and stores the quote.
     */
    public function detachPlacedOrder(?string $orderReference = null): void;
}
