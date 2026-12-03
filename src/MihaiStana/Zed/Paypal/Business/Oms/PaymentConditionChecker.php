<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Oms;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;

class PaymentConditionChecker implements PaymentConditionCheckerInterface
{
    public function __construct(protected PaypalRepositoryInterface $paypalRepository)
    {
    }

    /**
     * @param list<string> $statuses
     */
    public function isPaymentInStatus(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, array $statuses): bool
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment($paypalPaymentCriteriaTransfer);

        return $paypalPaymentTransfer !== null && in_array($paypalPaymentTransfer->getStatus(), $statuses, true);
    }

    public function isLatestTransactionSuccessful(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, string $transactionType): bool
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment($paypalPaymentCriteriaTransfer);

        if ($paypalPaymentTransfer === null) {
            return false;
        }

        $paypalPaymentTransactionTransfer = $this->paypalRepository->findLatestPaymentTransaction(
            $paypalPaymentTransfer->getIdPaypalPaymentOrFail(),
            $transactionType,
        );

        return $paypalPaymentTransactionTransfer !== null && $paypalPaymentTransactionTransfer->getIsSuccessful() === true;
    }
}
