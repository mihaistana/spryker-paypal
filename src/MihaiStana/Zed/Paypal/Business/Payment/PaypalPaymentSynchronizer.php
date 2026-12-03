<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapperInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;

class PaypalPaymentSynchronizer implements PaypalPaymentSynchronizerInterface
{
    /**
     * @var list<string>
     */
    protected const array FINAL_STATUSES = [
        PaypalConfig::PAYMENT_STATUS_VOIDED,
        PaypalConfig::PAYMENT_STATUS_REFUNDED,
    ];

    public function __construct(
        protected PaypalApiInterface $paypalApi,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaypalOrderCompleterInterface $paypalOrderCompleter,
        protected PaypalPaymentExpanderInterface $paypalPaymentExpander,
        protected PaymentTransactionMapperInterface $paymentTransactionMapper,
        protected PaymentWriterInterface $paymentWriter,
    ) {
    }

    public function synchronizePayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment($paypalPaymentCriteriaTransfer);

        if (
            $paypalPaymentTransfer === null
            || $paypalPaymentTransfer->getPaypalOrderId() === null
            || in_array($paypalPaymentTransfer->getStatus(), static::FINAL_STATUSES, true)
        ) {
            return $paypalPaymentTransfer;
        }

        $paypalOrderResponseTransfer = $this->paypalApi->getOrder(
            (new PaypalOrderActionRequestTransfer())->setPaypalOrderId($paypalPaymentTransfer->getPaypalOrderIdOrFail()),
        );

        if (!$paypalOrderResponseTransfer->getIsSuccessful()) {
            return $paypalPaymentTransfer;
        }

        if ($this->isApprovedButNotCompleted($paypalPaymentTransfer, (string)$paypalOrderResponseTransfer->getStatus())) {
            $this->paypalOrderCompleter->completeOrder($paypalPaymentCriteriaTransfer);

            return $this->paypalRepository->findPayment($paypalPaymentCriteriaTransfer);
        }

        $previousStatus = $paypalPaymentTransfer->getStatus();
        $paypalPaymentTransfer = $this->paypalPaymentExpander->expandWithPaypalOrderResponse($paypalPaymentTransfer, $paypalOrderResponseTransfer);

        if ($paypalPaymentTransfer->getStatus() === $previousStatus) {
            return $this->paymentWriter->savePayment($paypalPaymentTransfer);
        }

        return $this->paymentWriter->savePayment(
            $paypalPaymentTransfer,
            $this->paymentTransactionMapper->mapPaypalOrderResponseTransferToPaypalPaymentTransactionTransfer(
                $paypalOrderResponseTransfer,
                (new PaypalPaymentTransactionTransfer())->setType(PaypalConfig::TRANSACTION_TYPE_SYNC),
            ),
        );
    }

    protected function isApprovedButNotCompleted(PaypalPaymentTransfer $paypalPaymentTransfer, string $paypalOrderStatus): bool
    {
        return $paypalOrderStatus === PaypalConfig::PAYPAL_ORDER_STATUS_APPROVED
            && in_array($paypalPaymentTransfer->getStatus(), PaypalConfig::PAYMENT_STATUSES_COMPLETABLE, true);
    }
}
