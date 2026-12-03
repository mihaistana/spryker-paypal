<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api;

use Generated\Shared\Transfer\PaypalCaptureRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderPatchRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalRefundRequestTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\PaypalVoidRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;

interface PaypalApiInterface
{
    /**
     * `POST /v2/checkout/orders`
     */
    public function createOrder(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): PaypalOrderResponseTransfer;

    /**
     * `GET /v2/checkout/orders/{id}`
     */
    public function getOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer;

    /**
     * Specification:
     * - `PATCH /v2/checkout/orders/{id}`: replaces amount, items and shipping and adds invoice and custom id.
     * - Only allowed while the order is `CREATED` or `APPROVED`. PayPal answers 204 without body.
     */
    public function patchOrder(PaypalOrderPatchRequestTransfer $paypalOrderPatchRequestTransfer): PaypalOrderResponseTransfer;

    /**
     * `POST /v2/checkout/orders/{id}/authorize`
     */
    public function authorizeOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer;

    /**
     * `POST /v2/checkout/orders/{id}/capture`
     */
    public function captureOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer;

    /**
     * `POST /v2/payments/authorizations/{id}/capture`
     */
    public function captureAuthorization(PaypalCaptureRequestTransfer $paypalCaptureRequestTransfer): PaypalTransactionResponseTransfer;

    /**
     * `POST /v2/payments/authorizations/{id}/void`
     */
    public function voidAuthorization(PaypalVoidRequestTransfer $paypalVoidRequestTransfer): PaypalTransactionResponseTransfer;

    /**
     * `POST /v2/payments/captures/{id}/refund`
     */
    public function refundCapture(PaypalRefundRequestTransfer $paypalRefundRequestTransfer): PaypalTransactionResponseTransfer;

    /**
     * `POST /v1/notifications/verify-webhook-signature`
     *
     * Specification:
     * - Returns true only when PayPal answers `verification_status: SUCCESS`.
     */
    public function verifyWebhookSignature(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer, string $webhookId): bool;
}
