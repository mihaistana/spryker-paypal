<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Yves\Paypal\Quote;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ErrorTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Yves\Paypal\Quote\CheckoutQuoteUpdater;
use Spryker\Client\Quote\QuoteClientInterface;

/**
 * @group MihaiStanaTest
 * @group Yves
 * @group Paypal
 * @group Quote
 * @group CheckoutQuoteUpdaterTest
 */
class CheckoutQuoteUpdaterTest extends Unit
{
    public function testDetachPlacedOrderDetachesPaypalQuoteFromOrder(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote('paypal');
        $quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $quoteClientMock->method('getQuote')->willReturn($quoteTransfer);
        $quoteClientMock->expects($this->once())->method('setQuote')->with($quoteTransfer);

        // Act
        (new CheckoutQuoteUpdater($quoteClientMock))->detachPlacedOrder('DE--1');

        // Assert
        $this->assertNull($quoteTransfer->getOrderReference());
        $this->assertNull($quoteTransfer->getIsOrderPlacedSuccessfully());
        $this->assertCount(0, $quoteTransfer->getErrors());
    }

    public function testDetachPlacedOrderWithoutReferenceDetachesPaypalQuote(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote('paypal');
        $quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $quoteClientMock->method('getQuote')->willReturn($quoteTransfer);
        $quoteClientMock->expects($this->once())->method('setQuote');

        // Act
        (new CheckoutQuoteUpdater($quoteClientMock))->detachPlacedOrder();

        // Assert
        $this->assertNull($quoteTransfer->getOrderReference());
    }

    public function testDetachPlacedOrderKeepsQuoteOfAnotherOrder(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote('paypal');
        $quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $quoteClientMock->method('getQuote')->willReturn($quoteTransfer);
        $quoteClientMock->expects($this->never())->method('setQuote');

        // Act
        (new CheckoutQuoteUpdater($quoteClientMock))->detachPlacedOrder('DE--2');

        // Assert
        $this->assertSame('DE--1', $quoteTransfer->getOrderReference());
    }

    public function testDetachPlacedOrderKeepsQuotePaidWithOtherMethod(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote('dummyPaymentInvoice');
        $quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $quoteClientMock->method('getQuote')->willReturn($quoteTransfer);
        $quoteClientMock->expects($this->never())->method('setQuote');

        // Act
        (new CheckoutQuoteUpdater($quoteClientMock))->detachPlacedOrder();

        // Assert
        $this->assertTrue($quoteTransfer->getIsOrderPlacedSuccessfully());
    }

    public function testPrepareForSuccessStepRemovesStaleErrorsOfThePaidOrderQuote(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote('paypal');
        $quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $quoteClientMock->method('getQuote')->willReturn($quoteTransfer);
        $quoteClientMock->expects($this->once())->method('setQuote')->with($quoteTransfer);

        // Act
        $isPaidOrderQuote = (new CheckoutQuoteUpdater($quoteClientMock))->prepareForSuccessStep('DE--1');

        // Assert
        $this->assertTrue($isPaidOrderQuote);
        $this->assertCount(0, $quoteTransfer->getErrors());
        $this->assertSame('DE--1', $quoteTransfer->getOrderReference());
    }

    public function testPrepareForSuccessStepRejectsQuoteOfAnotherOrder(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote('paypal');
        $quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $quoteClientMock->method('getQuote')->willReturn($quoteTransfer);
        $quoteClientMock->expects($this->never())->method('setQuote');

        // Act
        $isPaidOrderQuote = (new CheckoutQuoteUpdater($quoteClientMock))->prepareForSuccessStep('DE--2');

        // Assert
        $this->assertFalse($isPaidOrderQuote);
        $this->assertCount(1, $quoteTransfer->getErrors());
    }

    public function testPrepareForSuccessStepRejectsMissingOrderReference(): void
    {
        // Arrange
        $quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $quoteClientMock->method('getQuote')->willReturn($this->createQuote('paypal'));

        // Act
        $isPaidOrderQuote = (new CheckoutQuoteUpdater($quoteClientMock))->prepareForSuccessStep(null);

        // Assert
        $this->assertFalse($isPaidOrderQuote);
    }

    protected function createQuote(string $paymentSelection): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->setOrderReference('DE--1')
            ->setIsOrderPlacedSuccessfully(true)
            ->setPayment((new PaymentTransfer())->setPaymentSelection($paymentSelection))
            ->addError((new ErrorTransfer())->setMessage('Order could not be processed.'));
    }
}
