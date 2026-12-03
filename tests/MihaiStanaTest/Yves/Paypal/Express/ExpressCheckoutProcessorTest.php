<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Yves\Paypal\Express;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Yves\Paypal\Express\ExpressCheckoutProcessor;
use MihaiStana\Yves\Paypal\Handler\PaypalPaymentHandlerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Spryker\Client\Quote\QuoteClientInterface;

/**
 * @group MihaiStanaTest
 * @group Yves
 * @group Paypal
 * @group Express
 * @group ExpressCheckoutProcessorTest
 */
class ExpressCheckoutProcessorTest extends Unit
{
    protected PaypalClientInterface&MockObject $paypalClientMock;

    protected QuoteClientInterface&MockObject $quoteClientMock;

    protected PaypalPaymentHandlerInterface&MockObject $paypalPaymentHandlerMock;

    protected QuoteTransfer $quoteTransfer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->quoteTransfer = new QuoteTransfer();
        $this->paypalClientMock = $this->createMock(PaypalClientInterface::class);
        $this->quoteClientMock = $this->createMock(QuoteClientInterface::class);
        $this->quoteClientMock->method('getQuote')->willReturnCallback(fn (): QuoteTransfer => $this->quoteTransfer);
        $this->paypalPaymentHandlerMock = $this->createMock(PaypalPaymentHandlerInterface::class);
        $this->paypalPaymentHandlerMock->method('addPaymentToQuote')->willReturnArgument(0);
        $this->paypalPaymentHandlerMock->method('addReturnUrlsToQuote')->willReturnArgument(0);
    }

    public function testCreateOrderRemembersTheOrderOnTheQuote(): void
    {
        // Arrange
        $this->paypalClientMock->method('createExpressOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setPaypalOrderId('ORDER-1'));
        $this->quoteClientMock->expects($this->once())->method('setQuote');
        $this->paypalPaymentHandlerMock->expects($this->once())->method('addReturnUrlsToQuote');

        // Act
        $paypalOrderResponseTransfer = $this->createProcessor()->createOrder();

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame('ORDER-1', $this->quoteTransfer->getPaymentOrFail()->getPaypalOrFail()->getExpressOrderId());
        $this->assertNull($this->quoteTransfer->getPaymentOrFail()->getPaymentSelection());
    }

    public function testCreateOrderLeavesQuoteUntouchedOnFailure(): void
    {
        // Arrange
        $this->paypalClientMock->method('createExpressOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(false));
        $this->quoteClientMock->expects($this->never())->method('setQuote');

        // Act
        $paypalOrderResponseTransfer = $this->createProcessor()->createOrder();

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertNull($this->quoteTransfer->getPayment());
    }

    public function testApproveOrderStoresTheExpandedQuote(): void
    {
        // Arrange
        $expandedQuoteTransfer = (new QuoteTransfer())->setPayment(
            (new PaymentTransfer())->setPaymentSelection('paypal')->setPaypal((new PaypalPaymentTransfer())->setPaypalOrderId('ORDER-1')),
        );
        $this->paypalClientMock->expects($this->once())
            ->method('approveExpressOrder')
            ->with($this->callback(fn (PaypalExpressApprovalRequestTransfer $request): bool => $request->getPaypalOrderId() === 'ORDER-1'))
            ->willReturn((new PaypalExpressApprovalResponseTransfer())->setIsSuccessful(true)->setQuote($expandedQuoteTransfer));
        $this->paypalPaymentHandlerMock->expects($this->once())->method('addPaymentToQuote');
        $this->quoteClientMock->expects($this->once())->method('setQuote')->with($expandedQuoteTransfer);

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createProcessor()->approveOrder('ORDER-1');

        // Assert
        $this->assertTrue($paypalExpressApprovalResponseTransfer->getIsSuccessful());
    }

    public function testApproveOrderDoesNotStoreQuoteWhenRejected(): void
    {
        // Arrange
        $this->paypalClientMock->method('approveExpressOrder')->willReturn((new PaypalExpressApprovalResponseTransfer())->setIsSuccessful(false));
        $this->quoteClientMock->expects($this->never())->method('setQuote');

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createProcessor()->approveOrder('ORDER-1');

        // Assert
        $this->assertFalse($paypalExpressApprovalResponseTransfer->getIsSuccessful());
    }

    protected function createProcessor(): ExpressCheckoutProcessor
    {
        return new ExpressCheckoutProcessor($this->paypalClientMock, $this->quoteClientMock, $this->paypalPaymentHandlerMock);
    }
}
