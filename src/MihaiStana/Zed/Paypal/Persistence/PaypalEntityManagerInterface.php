<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Persistence;

use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalWebhookEventTransfer;

interface PaypalEntityManagerInterface
{
    /**
     * Specification:
     * - Creates the payment when `idPaypalPayment` is not set, updates it otherwise.
     */
    public function savePayment(PaypalPaymentTransfer $paypalPaymentTransfer): PaypalPaymentTransfer;

    public function createPaymentTransaction(PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer): PaypalPaymentTransactionTransfer;

    /**
     * Specification:
     * - Inserts the webhook event.
     * - Returns null when an event with the same `eventId` already exists (unique constraint).
     */
    public function createWebhookEvent(PaypalWebhookEventTransfer $paypalWebhookEventTransfer): ?PaypalWebhookEventTransfer;

    /**
     * Specification:
     * - Updates status and error message of an existing webhook event.
     */
    public function updateWebhookEventStatus(PaypalWebhookEventTransfer $paypalWebhookEventTransfer): void;
}
