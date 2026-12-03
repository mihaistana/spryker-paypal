<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Order;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;

class PaypalOrderCreator implements PaypalOrderCreatorInterface
{
    public const string ERROR_NAME_PAYMENT_ALREADY_COMPLETED = 'PAYMENT_ALREADY_COMPLETED';

    protected const string REQUEST_ID_PATTERN = 'create-order-%s';

    public function __construct(
        protected PaypalOrderRequestBuilderInterface $paypalOrderRequestBuilder,
        protected PaypalApiInterface $paypalApi,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaymentWriterInterface $paymentWriter,
    ) {
    }

    public function createOrder(PaypalCreateOrderRequestTransfer $paypalCreateOrderRequestTransfer): PaypalOrderResponseTransfer
    {
        $paypalPaymentTransfer = $this->findPayment($paypalCreateOrderRequestTransfer);

        if ($paypalPaymentTransfer !== null && in_array($paypalPaymentTransfer->getStatus(), PaypalConfig::PAYMENT_STATUSES_COMPLETED, true)) {
            return (new PaypalOrderResponseTransfer())
                ->setIsSuccessful(false)
                ->setPaypalOrderId($paypalPaymentTransfer->getPaypalOrderId())
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_PAYMENT_ALREADY_COMPLETED));
        }

        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($paypalCreateOrderRequestTransfer);
        $paypalOrderRequestTransfer->setRequestId($this->buildRequestId($paypalOrderRequestTransfer));

        $paypalOrderResponseTransfer = $this->paypalApi->createOrder($paypalOrderRequestTransfer);

        if ($paypalCreateOrderRequestTransfer->getIdSalesOrder() === null) {
            return $paypalOrderResponseTransfer;
        }

        $paypalPaymentTransfer ??= (new PaypalPaymentTransfer())
            ->setFkSalesOrder($paypalCreateOrderRequestTransfer->getIdSalesOrderOrFail())
            ->setAmountCaptured(0)
            ->setAmountRefunded(0);

        $paypalPaymentTransfer
            ->setOrderReference($paypalCreateOrderRequestTransfer->getOrderReference())
            ->setIntent($paypalOrderRequestTransfer->getIntentOrFail())
            ->setStatus($paypalOrderResponseTransfer->getIsSuccessful() ? PaypalConfig::PAYMENT_STATUS_CREATED : PaypalConfig::PAYMENT_STATUS_CREATE_FAILED)
            ->setPaypalOrderId($paypalOrderResponseTransfer->getPaypalOrderId() ?? $paypalPaymentTransfer->getPaypalOrderId())
            ->setPaypalOrderStatus($paypalOrderResponseTransfer->getStatus())
            ->setApproveUrl($paypalOrderResponseTransfer->getApproveUrl() ?? $paypalPaymentTransfer->getApproveUrl())
            ->setCurrencyCode($paypalOrderRequestTransfer->getCurrencyCodeOrFail())
            ->setAmount($paypalOrderRequestTransfer->getTotalAmountOrFail());

        $this->paymentWriter->savePayment(
            $paypalPaymentTransfer,
            (new PaypalPaymentTransactionTransfer())
                ->setType(PaypalConfig::TRANSACTION_TYPE_CREATE_ORDER)
                ->setRequestId($paypalOrderRequestTransfer->getRequestId())
                ->setPaypalResourceId($paypalOrderResponseTransfer->getPaypalOrderId())
                ->setStatus($paypalOrderResponseTransfer->getStatus())
                ->setAmount($paypalOrderRequestTransfer->getTotalAmount())
                ->setCurrencyCode($paypalOrderRequestTransfer->getCurrencyCode())
                ->setIsSuccessful($paypalOrderResponseTransfer->getIsSuccessful())
                ->setError($paypalOrderResponseTransfer->getError()),
        );

        return $paypalOrderResponseTransfer;
    }

    protected function findPayment(PaypalCreateOrderRequestTransfer $paypalCreateOrderRequestTransfer): ?PaypalPaymentTransfer
    {
        if ($paypalCreateOrderRequestTransfer->getIdSalesOrder() === null) {
            return null;
        }

        return $this->paypalRepository->findPayment(
            (new PaypalPaymentCriteriaTransfer())->setIdSalesOrder($paypalCreateOrderRequestTransfer->getIdSalesOrder()),
        );
    }

    /**
     * Orders without a reference (express checkout before order placement) are sent without idempotency key.
     */
    protected function buildRequestId(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): ?string
    {
        if ($paypalOrderRequestTransfer->getReferenceId() === null) {
            return null;
        }

        return sprintf(static::REQUEST_ID_PATTERN, sha1(implode('|', [
            $paypalOrderRequestTransfer->getReferenceId(),
            $paypalOrderRequestTransfer->getTotalAmount(),
            $paypalOrderRequestTransfer->getCurrencyCode(),
        ])));
    }
}
