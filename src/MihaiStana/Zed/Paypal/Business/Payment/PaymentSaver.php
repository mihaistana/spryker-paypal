<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig as SharedPaypalConfig;
use MihaiStana\Zed\Paypal\PaypalConfig;

class PaymentSaver implements PaymentSaverInterface
{
    public function __construct(
        protected PaymentWriterInterface $paymentWriter,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function saveOrderPayment(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): void
    {
        $paymentTransfer = $quoteTransfer->getPayment();

        if ($paymentTransfer === null || $paymentTransfer->getPaymentSelection() !== SharedPaypalConfig::PAYMENT_METHOD_PAYPAL) {
            return;
        }

        $totalsTransfer = $quoteTransfer->getTotalsOrFail();
        $quotePaypalPaymentTransfer = $paymentTransfer->getPaypal();

        $this->paymentWriter->savePayment(
            (new PaypalPaymentTransfer())
                ->setFkSalesOrder($saveOrderTransfer->getIdSalesOrderOrFail())
                ->setOrderReference($saveOrderTransfer->getOrderReference())
                ->setPaypalOrderId($quotePaypalPaymentTransfer?->getPaypalOrderId())
                ->setIntent($quotePaypalPaymentTransfer?->getIntent() ?? $this->paypalConfig->getPaymentIntent())
                ->setStatus(PaypalConfig::PAYMENT_STATUS_NEW)
                ->setCurrencyCode($quoteTransfer->getCurrencyOrFail()->getCodeOrFail())
                ->setAmount($totalsTransfer->getPriceToPay() ?? $totalsTransfer->getGrandTotalOrFail())
                ->setAmountCaptured(0)
                ->setAmountRefunded(0),
        );
    }
}
