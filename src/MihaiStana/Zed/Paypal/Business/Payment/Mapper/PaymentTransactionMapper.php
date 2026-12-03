<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment\Mapper;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;

class PaymentTransactionMapper implements PaymentTransactionMapperInterface
{
    public function mapPaypalOrderResponseTransferToPaypalPaymentTransactionTransfer(
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
        PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer,
    ): PaypalPaymentTransactionTransfer {
        return $paypalPaymentTransactionTransfer
            ->setIsSuccessful((bool)$paypalOrderResponseTransfer->getIsSuccessful())
            ->setPaypalResourceId(
                $paypalOrderResponseTransfer->getCaptureId()
                ?? $paypalOrderResponseTransfer->getAuthorizationId()
                ?? $paypalOrderResponseTransfer->getPaypalOrderId(),
            )
            ->setStatus(
                $paypalOrderResponseTransfer->getCaptureStatus()
                ?? $paypalOrderResponseTransfer->getAuthorizationStatus()
                ?? $paypalOrderResponseTransfer->getStatus(),
            )
            ->setError($paypalOrderResponseTransfer->getError());
    }

    public function mapPaypalTransactionResponseTransferToPaypalPaymentTransactionTransfer(
        PaypalTransactionResponseTransfer $paypalTransactionResponseTransfer,
        PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer,
    ): PaypalPaymentTransactionTransfer {
        return $paypalPaymentTransactionTransfer
            ->setIsSuccessful((bool)$paypalTransactionResponseTransfer->getIsSuccessful())
            ->setPaypalResourceId($paypalTransactionResponseTransfer->getId())
            ->setStatus($paypalTransactionResponseTransfer->getStatus())
            ->setError($paypalTransactionResponseTransfer->getError());
    }
}
