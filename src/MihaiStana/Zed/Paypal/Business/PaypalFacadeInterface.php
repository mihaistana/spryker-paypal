<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business;

use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RefundTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentRequestTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentResponseTransfer;

interface PaypalFacadeInterface
{
    /**
     * Specification:
     * - Requires `PaypalCreateOrderRequestTransfer.quote` with currency, totals and items.
     * - Creates a PayPal order (Orders v2) with intent from the request or from module config.
     * - Sends line items and an amount breakdown that always adds up to the quote's price to pay.
     * - Sends the quote's single shipping address; multiple addresses result in `NO_SHIPPING`.
     * - When `idSalesOrder` is set, persists the PayPal order id on the payment and logs the API transaction.
     * - Returns the PayPal order id, status and approve URL, or the PayPal error.
     *
     * @api
     */
    public function createPaypalOrder(PaypalCreateOrderRequestTransfer $paypalCreateOrderRequestTransfer): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - Requires `PaypalOrderActionRequestTransfer.paypalOrderId`.
     * - Fetches the current state of the PayPal order from PayPal.
     *
     * @api
     */
    public function getPaypalOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - Finds the persisted payment by sales order id and/or PayPal order id.
     * - Returns null when no criteria are set or nothing matches.
     *
     * @api
     */
    public function findPaypalPayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer;

    /**
     * Specification:
     * - Does nothing when the quote payment selection is not the PayPal method.
     * - Persists the PayPal payment of the placed order with status `new`, the configured intent,
     *   quote currency and price to pay.
     * - Keeps a PayPal order id that is already on `QuoteTransfer.payment.paypal` (express checkout).
     *
     * @api
     */
    public function savePaypalPayment(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): void;

    /**
     * Specification:
     * - Captures (intent CAPTURE) or authorizes (intent AUTHORIZE) the approved PayPal order of the payment.
     * - Idempotent: safe to call from the return URL, the webhook and the OMS for the same payment.
     * - Recoverable PayPal errors (e.g. `INSTRUMENT_DECLINED`) leave the payment status unchanged so the buyer can retry.
     * - Returns the PayPal order response, including the error when the call failed.
     *
     * @api
     */
    public function completePaypalOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - Fetches the PayPal order and updates the payment status from it.
     * - Completes approved orders that were not completed yet.
     * - Returns the updated payment, or null when it does not exist.
     *
     * @api
     */
    public function synchronizePaypalPayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer;

    /**
     * Specification:
     * - Captures the full authorized amount of the payment.
     * - Sets status `captured`, `capture_pending` or, on a PayPal 422, `capture_failed`.
     *
     * @api
     */
    public function capturePaypalAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer;

    /**
     * Specification:
     * - Voids the authorization of the payment and sets status `voided`.
     *
     * @api
     */
    public function voidPaypalAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer;

    /**
     * Specification:
     * - Requires `RefundTransfer.fkSalesOrder` and `RefundTransfer.amount`, e.g. from `RefundFacade::calculateRefund()`.
     * - Refunds the amount on the PayPal capture; partial refunds are supported.
     * - On success updates the refunded amount and status and saves the refund via `RefundFacade::saveRefund()`.
     *
     * @api
     */
    public function refundPaypalPayment(RefundTransfer $refundTransfer): PaypalTransactionResponseTransfer;

    /**
     * Specification:
     * - Returns true when the payment exists and its status is one of the given statuses.
     *
     * @api
     *
     * @param list<string> $statuses
     */
    public function isPaypalPaymentInStatus(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, array $statuses): bool;

    /**
     * Specification:
     * - Returns true when the latest payment transaction of the given type succeeded.
     *
     * @api
     */
    public function isLatestPaypalTransactionSuccessful(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, string $transactionType): bool;

    /**
     * Specification:
     * - Requires the raw request body and the `PAYPAL-*` transmission headers.
     * - Verifies the signature with PayPal using `PaypalConstants::WEBHOOK_ID`; unverified events are not stored.
     * - Stores each verified event once and synchronizes the related payment for handled event types.
     * - Redelivered events are skipped unless their previous processing failed.
     * - Never throws for PayPal or payment errors; the result is reported in `PaypalWebhookResponseTransfer.status`.
     *
     * @api
     */
    public function processPaypalWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer;

    /**
     * Specification:
     * - Does nothing unless PayPal is the selected payment method and the order was placed successfully.
     * - Creates the PayPal order using return/cancel URLs and locale from `QuoteTransfer.payment.paypal`.
     * - Sets `CheckoutResponseTransfer.isExternalRedirect` and `redirectUrl` to the PayPal approve link.
     * - Marks the checkout response as failed when the PayPal order cannot be created or the approve link
     *   points to an unexpected host.
     *
     * @api
     */
    public function expandCheckoutResponseWithPaypalRedirect(
        QuoteTransfer $quoteTransfer,
        CheckoutResponseTransfer $checkoutResponseTransfer
    ): CheckoutResponseTransfer;

    /**
     * Specification:
     * - Returns true when `paymentIdentifier` is set and `dataPayload` contains `provider: Paypal`.
     *
     * @api
     */
    public function isPaypalOrderPaymentUpdate(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): bool;

    /**
     * Specification:
     * - Completes the PayPal order identified by `paymentIdentifier` (the `token` PayPal appended to the return URL).
     * - Returns `isSuccessful: false` only when no payment exists for that PayPal order.
     * - Reports `paymentStatus` (`completed`, `declined`, `failed`), `orderReference`, the `approveUrl` for declined
     *   funding sources and the PayPal `errorName` for failures in `dataPayload`.
     *
     * @api
     */
    public function updatePaypalOrderPayment(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): UpdateOrderPaymentResponseTransfer;

    /**
     * Specification:
     * - Creates a PayPal order from the cart for the PayPal Express buttons (JS SDK). No sales order exists yet.
     * - The buyer selects the shipping address on PayPal and confirms the order in the shop afterwards.
     * - Returns the PayPal order id; fails with `EMPTY_CART` for quotes without items.
     *
     * @api
     */
    public function createPaypalExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - Verifies that the approved PayPal order belongs to the quote (`payment.paypal.expressOrderId`), is `APPROVED`
     *   and uses the quote currency.
     * - Returns the quote with the PayPal buyer as guest customer (logged-in customers are kept), the PayPal shipping
     *   address on all items and as billing address, and PayPal as selected payment.
     * - The order is updated to the final amount and captured or authorized after the checkout.
     *
     * @api
     */
    public function approvePaypalExpressOrder(
        PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer
    ): PaypalExpressApprovalResponseTransfer;
}
