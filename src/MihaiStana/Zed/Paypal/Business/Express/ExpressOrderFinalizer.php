<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderPatchRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderRequestBuilderInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;

class ExpressOrderFinalizer implements ExpressOrderFinalizerInterface
{
    public const string ERROR_NAME_ORDER_MISMATCH = 'EXPRESS_ORDER_MISMATCH';

    public function __construct(
        protected PaypalOrderRequestBuilderInterface $paypalOrderRequestBuilder,
        protected PaypalApiInterface $paypalApi,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaymentWriterInterface $paymentWriter,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function finalizeExpressOrder(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): PaypalOrderResponseTransfer
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment(
            (new PaypalPaymentCriteriaTransfer())->setIdSalesOrder($saveOrderTransfer->getIdSalesOrderOrFail()),
        );
        $paypalOrderId = $quoteTransfer->getPaymentOrFail()->getPaypalOrFail()->getPaypalOrderIdOrFail();

        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build(
            (new PaypalCreateOrderRequestTransfer())
                ->setQuote($quoteTransfer)
                ->setIdSalesOrder($saveOrderTransfer->getIdSalesOrder())
                ->setOrderReference($saveOrderTransfer->getOrderReference()),
        );

        $paypalOrderResponseTransfer = $this->verifyOrder($quoteTransfer, $paypalOrderId);

        if ($paypalOrderResponseTransfer->getIsSuccessful()) {
            $paypalOrderResponseTransfer = $this->paypalApi->patchOrder(
                (new PaypalOrderPatchRequestTransfer())
                    ->setPaypalOrderId($paypalOrderId)
                    ->setOrder($paypalOrderRequestTransfer),
            );
        }

        if ($paypalPaymentTransfer === null) {
            return $paypalOrderResponseTransfer;
        }

        $paypalPaymentTransfer
            ->setStatus($paypalOrderResponseTransfer->getIsSuccessful() ? PaypalConfig::PAYMENT_STATUS_CREATED : PaypalConfig::PAYMENT_STATUS_CREATE_FAILED)
            ->setPaypalOrderStatus($paypalOrderResponseTransfer->getIsSuccessful() ? PaypalConfig::PAYPAL_ORDER_STATUS_APPROVED : $paypalPaymentTransfer->getPaypalOrderStatus())
            ->setApproveUrl($paypalPaymentTransfer->getApproveUrl() ?? $this->paypalConfig->getCheckoutNowUrl($paypalOrderId))
            ->setAmount($paypalOrderRequestTransfer->getTotalAmountOrFail())
            ->setCurrencyCode($paypalOrderRequestTransfer->getCurrencyCodeOrFail());

        $this->paymentWriter->savePayment(
            $paypalPaymentTransfer,
            (new PaypalPaymentTransactionTransfer())
                ->setType(PaypalConfig::TRANSACTION_TYPE_PATCH_ORDER)
                ->setPaypalResourceId($paypalOrderId)
                ->setAmount($paypalOrderRequestTransfer->getTotalAmount())
                ->setCurrencyCode($paypalOrderRequestTransfer->getCurrencyCode())
                ->setIsSuccessful($paypalOrderResponseTransfer->getIsSuccessful())
                ->setError($paypalOrderResponseTransfer->getError()),
        );

        return $paypalOrderResponseTransfer->setOrderReference($saveOrderTransfer->getOrderReference());
    }

    /**
     * The PayPal order id may come from a headless client: it must be approved and created for this cart
     * (`custom_id` is the cart uuid, empty for Yves session carts without uuid).
     */
    protected function verifyOrder(QuoteTransfer $quoteTransfer, string $paypalOrderId): PaypalOrderResponseTransfer
    {
        $paypalOrderResponseTransfer = $this->paypalApi->getOrder((new PaypalOrderActionRequestTransfer())->setPaypalOrderId($paypalOrderId));

        if (!$paypalOrderResponseTransfer->getIsSuccessful()) {
            return $paypalOrderResponseTransfer;
        }

        if (
            $paypalOrderResponseTransfer->getStatus() !== PaypalConfig::PAYPAL_ORDER_STATUS_APPROVED
            || $paypalOrderResponseTransfer->getCustomId() !== $quoteTransfer->getUuid()
        ) {
            return (new PaypalOrderResponseTransfer())
                ->setIsSuccessful(false)
                ->setPaypalOrderId($paypalOrderId)
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_ORDER_MISMATCH));
        }

        return $paypalOrderResponseTransfer;
    }
}
