<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Persistence;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalWebhookEventTransfer;

interface PaypalRepositoryInterface
{
    /**
     * Specification:
     * - Finds a payment by sales order id or PayPal order id, whichever criteria are set.
     * - Returns null when no criteria are set or nothing matches.
     */
    public function findPayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer;

    public function findLatestPaymentTransaction(int $idPaypalPayment, string $type): ?PaypalPaymentTransactionTransfer;

    public function findWebhookEventByEventId(string $eventId): ?PaypalWebhookEventTransfer;
}
