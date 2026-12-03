<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalRefundRequestTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\RefundTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapperInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;
use Spryker\Zed\Refund\Business\RefundFacadeInterface;

class PaymentRefunder implements PaymentRefunderInterface
{
    use TransactionTrait;

    public const string ERROR_NAME_CAPTURE_NOT_FOUND = 'CAPTURE_NOT_FOUND';

    protected const string REQUEST_ID_PATTERN = 'refund-%s-%s';

    public function __construct(
        protected PaypalApiInterface $paypalApi,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaymentTransactionMapperInterface $paymentTransactionMapper,
        protected PaymentWriterInterface $paymentWriter,
        protected RefundFacadeInterface $refundFacade,
        protected CurrencyFacadeInterface $currencyFacade,
    ) {
    }

    public function refundPayment(RefundTransfer $refundTransfer): PaypalTransactionResponseTransfer
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment(
            (new PaypalPaymentCriteriaTransfer())->setIdSalesOrder($refundTransfer->getFkSalesOrderOrFail()),
        );

        if ($paypalPaymentTransfer === null || $paypalPaymentTransfer->getCaptureId() === null) {
            return (new PaypalTransactionResponseTransfer())
                ->setIsSuccessful(false)
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_CAPTURE_NOT_FOUND));
        }

        $amount = (int)$refundTransfer->getAmount();

        if ($amount <= 0) {
            return (new PaypalTransactionResponseTransfer())->setIsSuccessful(true);
        }

        $paypalRefundRequestTransfer = $this->createRefundRequest($paypalPaymentTransfer, $refundTransfer, $amount);
        $paypalTransactionResponseTransfer = $this->paypalApi->refundCapture($paypalRefundRequestTransfer);

        if ($paypalTransactionResponseTransfer->getIsSuccessful()) {
            $paypalPaymentTransfer = $this->addRefundedAmount($paypalPaymentTransfer, $amount);
        }

        $paypalPaymentTransactionTransfer = $this->paymentTransactionMapper->mapPaypalTransactionResponseTransferToPaypalPaymentTransactionTransfer(
            $paypalTransactionResponseTransfer,
            (new PaypalPaymentTransactionTransfer())
                ->setType(PaypalConfig::TRANSACTION_TYPE_REFUND)
                ->setRequestId($paypalRefundRequestTransfer->getRequestId())
                ->setAmount($amount)
                ->setCurrencyCode($paypalPaymentTransfer->getCurrencyCode()),
        );

        $this->getTransactionHandler()->handleTransaction(
            function () use ($paypalPaymentTransfer, $paypalPaymentTransactionTransfer, $paypalTransactionResponseTransfer, $refundTransfer): void {
                $this->paymentWriter->savePayment($paypalPaymentTransfer, $paypalPaymentTransactionTransfer);

                if ($paypalTransactionResponseTransfer->getIsSuccessful()) {
                    $this->refundFacade->saveRefund($refundTransfer);
                }
            },
        );

        return $paypalTransactionResponseTransfer;
    }

    protected function createRefundRequest(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        RefundTransfer $refundTransfer,
        int $amount
    ): PaypalRefundRequestTransfer {
        $currencyCode = $paypalPaymentTransfer->getCurrencyCodeOrFail();

        return (new PaypalRefundRequestTransfer())
            ->setCaptureId($paypalPaymentTransfer->getCaptureIdOrFail())
            ->setAmount($amount)
            ->setCurrencyCode($currencyCode)
            ->setFractionDigits($this->currencyFacade->fromIsoCode($currencyCode)->getFractionDigits())
            ->setInvoiceId($paypalPaymentTransfer->getOrderReference())
            ->setRequestId(sprintf(
                static::REQUEST_ID_PATTERN,
                $paypalPaymentTransfer->getCaptureIdOrFail(),
                sha1(sprintf('%s|%d', implode(',', $this->getSortedItemIds($refundTransfer)), $amount)),
            ));
    }

    /**
     * @return list<int>
     */
    protected function getSortedItemIds(RefundTransfer $refundTransfer): array
    {
        $itemIds = [];

        foreach ($refundTransfer->getItems() as $itemTransfer) {
            $itemIds[] = (int)$itemTransfer->getIdSalesOrderItem();
        }

        sort($itemIds);

        return $itemIds;
    }

    protected function addRefundedAmount(PaypalPaymentTransfer $paypalPaymentTransfer, int $amount): PaypalPaymentTransfer
    {
        $amountRefunded = (int)$paypalPaymentTransfer->getAmountRefunded() + $amount;
        $amountCaptured = (int)($paypalPaymentTransfer->getAmountCaptured() ?: $paypalPaymentTransfer->getAmount());

        return $paypalPaymentTransfer
            ->setAmountRefunded($amountRefunded)
            ->setStatus($amountRefunded >= $amountCaptured ? PaypalConfig::PAYMENT_STATUS_REFUNDED : PaypalConfig::PAYMENT_STATUS_PARTIALLY_REFUNDED);
    }
}
