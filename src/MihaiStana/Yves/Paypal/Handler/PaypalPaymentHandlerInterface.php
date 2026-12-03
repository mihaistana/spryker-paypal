<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Handler;

use Generated\Shared\Transfer\QuoteTransfer;

interface PaypalPaymentHandlerInterface
{
    /**
     * Specification:
     * - Sets PayPal as payment provider and method of the quote.
     * - Stores absolute return and cancel URLs of this shop and the current locale on `QuoteTransfer.payment.paypal`,
     *   so Zed can create the PayPal order after the order is placed.
     */
    public function addPaymentToQuote(QuoteTransfer $quoteTransfer): QuoteTransfer;

    /**
     * Specification:
     * - Sets the absolute return and cancel URLs and the current locale on `QuoteTransfer.payment.paypal`.
     * - Does not select PayPal as payment method.
     */
    public function addReturnUrlsToQuote(QuoteTransfer $quoteTransfer): QuoteTransfer;
}
