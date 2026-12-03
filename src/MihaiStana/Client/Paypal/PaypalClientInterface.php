<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Client\Paypal;

use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface PaypalClientInterface
{
    /**
     * Specification:
     * - Forwards a received PayPal webhook (raw body and `PAYPAL-*` transmission headers) to Zed.
     * - Zed verifies the signature, stores the event once and synchronizes the related payment.
     *
     * @api
     */
    public function processWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer;

    /**
     * Specification:
     * - Requires `PaypalPaymentCriteriaTransfer.paypalOrderId` (the `token` PayPal appends to the return URL).
     * - Captures or authorizes the approved PayPal order in Zed. Idempotent.
     * - Returns the order response including the shop order reference and, after recoverable errors
     *   such as `INSTRUMENT_DECLINED`, the approve link to send the buyer back to PayPal.
     *
     * @api
     */
    public function completeOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - Creates a PayPal order from the cart for the PayPal Express buttons and returns its id.
     * - Store the id in `QuoteTransfer.payment.paypal.expressOrderId`; `approveExpressOrder()` only accepts that order.
     *
     * @api
     */
    public function createExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - Verifies the order approved in the PayPal popup and returns the quote with customer, shipping and billing
     *   address and PayPal as payment, ready for the shipment step.
     *
     * @api
     */
    public function approveExpressOrder(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer;
}
