<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Payment;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use Generated\Shared\Transfer\TotalsTransfer;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentSaver;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Payment
 * @group PaymentSaverTest
 */
class PaymentSaverTest extends Unit
{
    public function testSaveOrderPaymentPersistsNewPaypalPayment(): void
    {
        // Arrange
        $paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $paymentWriterMock->expects($this->once())
            ->method('savePayment')
            ->with($this->callback(fn (PaypalPaymentTransfer $paypalPaymentTransfer): bool => $paypalPaymentTransfer->getFkSalesOrder() === 10
                && $paypalPaymentTransfer->getOrderReference() === 'DE--10'
                && $paypalPaymentTransfer->getStatus() === PaypalConfig::PAYMENT_STATUS_NEW
                && $paypalPaymentTransfer->getIntent() === 'CAPTURE'
                && $paypalPaymentTransfer->getCurrencyCode() === 'EUR'
                && $paypalPaymentTransfer->getAmount() === 2590
                && $paypalPaymentTransfer->getPaypalOrderId() === null))
            ->willReturnArgument(0);

        // Act
        (new PaymentSaver($paymentWriterMock, new PaypalConfig()))->saveOrderPayment($this->createQuote('paypal'), $this->createSaveOrder());
    }

    public function testSaveOrderPaymentKeepsPaypalOrderIdOfExpressCheckout(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote('paypal');
        $quoteTransfer->getPaymentOrFail()->setPaypal((new PaypalPaymentTransfer())->setPaypalOrderId('ORDER-EXPRESS'));

        $paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $paymentWriterMock->expects($this->once())
            ->method('savePayment')
            ->with($this->callback(fn (PaypalPaymentTransfer $paypalPaymentTransfer): bool => $paypalPaymentTransfer->getPaypalOrderId() === 'ORDER-EXPRESS'))
            ->willReturnArgument(0);

        // Act
        (new PaymentSaver($paymentWriterMock, new PaypalConfig()))->saveOrderPayment($quoteTransfer, $this->createSaveOrder());
    }

    public function testSaveOrderPaymentIgnoresOtherPaymentMethods(): void
    {
        // Arrange
        $paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $paymentWriterMock->expects($this->never())->method('savePayment');

        // Act
        (new PaymentSaver($paymentWriterMock, new PaypalConfig()))->saveOrderPayment($this->createQuote('dummyPaymentInvoice'), $this->createSaveOrder());
    }

    protected function createQuote(string $paymentSelection): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->setPayment((new PaymentTransfer())->setPaymentSelection($paymentSelection))
            ->setCurrency((new CurrencyTransfer())->setCode('EUR'))
            ->setTotals((new TotalsTransfer())->setPriceToPay(2590)->setGrandTotal(2590));
    }

    protected function createSaveOrder(): SaveOrderTransfer
    {
        return (new SaveOrderTransfer())->setIdSalesOrder(10)->setOrderReference('DE--10');
    }
}
