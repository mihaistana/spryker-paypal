<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Express;

use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Yves\Paypal\Handler\PaypalPaymentHandlerInterface;
use Spryker\Client\Quote\QuoteClientInterface;

class ExpressCheckoutProcessor implements ExpressCheckoutProcessorInterface
{
    public function __construct(
        protected PaypalClientInterface $paypalClient,
        protected QuoteClientInterface $quoteClient,
        protected PaypalPaymentHandlerInterface $paypalPaymentHandler,
    ) {
    }

    public function createOrder(): PaypalOrderResponseTransfer
    {
        $quoteTransfer = $this->paypalPaymentHandler->addReturnUrlsToQuote($this->quoteClient->getQuote());
        $paypalOrderResponseTransfer = $this->paypalClient->createExpressOrder($quoteTransfer);

        if (!$paypalOrderResponseTransfer->getIsSuccessful() || $paypalOrderResponseTransfer->getPaypalOrderId() === null) {
            return $paypalOrderResponseTransfer->setIsSuccessful(false);
        }

        $paymentTransfer = $quoteTransfer->getPayment() ?? new PaymentTransfer();
        $paymentTransfer->setPaypal(
            ($paymentTransfer->getPaypal() ?? new PaypalPaymentTransfer())->setExpressOrderId($paypalOrderResponseTransfer->getPaypalOrderId()),
        );

        $this->quoteClient->setQuote($quoteTransfer->setPayment($paymentTransfer));

        return $paypalOrderResponseTransfer;
    }

    public function approveOrder(string $paypalOrderId): PaypalExpressApprovalResponseTransfer
    {
        $paypalExpressApprovalResponseTransfer = $this->paypalClient->approveExpressOrder(
            (new PaypalExpressApprovalRequestTransfer())
                ->setQuote($this->quoteClient->getQuote())
                ->setPaypalOrderId($paypalOrderId),
        );

        if (!$paypalExpressApprovalResponseTransfer->getIsSuccessful()) {
            return $paypalExpressApprovalResponseTransfer;
        }

        $quoteTransfer = $this->paypalPaymentHandler->addPaymentToQuote($paypalExpressApprovalResponseTransfer->getQuoteOrFail());
        $this->quoteClient->setQuote($quoteTransfer);

        return $paypalExpressApprovalResponseTransfer->setQuote($quoteTransfer);
    }
}
