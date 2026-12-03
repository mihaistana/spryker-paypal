<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Oms;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;

interface PaymentConditionCheckerInterface
{
    /**
     * @param list<string> $statuses
     */
    public function isPaymentInStatus(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, array $statuses): bool;

    public function isLatestTransactionSuccessful(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, string $transactionType): bool;
}
