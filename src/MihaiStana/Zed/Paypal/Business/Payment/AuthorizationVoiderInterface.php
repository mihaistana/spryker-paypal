<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;

interface AuthorizationVoiderInterface
{
    /**
     * Specification:
     * - Voids the authorization of the payment and sets status `voided`.
     * - Idempotent: returns success without an API call when the payment is already voided.
     * - Errors leave the status unchanged.
     */
    public function voidAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer;
}
