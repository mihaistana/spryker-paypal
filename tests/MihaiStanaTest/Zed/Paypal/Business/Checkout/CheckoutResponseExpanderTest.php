<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Checkout;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use MihaiStana\Zed\Paypal\Business\Checkout\CheckoutResponseExpander;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderFinalizerInterface;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderCreatorInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Checkout
 * @group CheckoutResponseExpanderTest
 */
class CheckoutResponseExpanderTest extends Unit
{
    protected const string APPROVE_URL = 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1';

    protected PaypalOrderCreatorInterface&MockObject $paypalOrderCreatorMock;

    protected ExpressOrderFinalizerInterface&MockObject $expressOrderFinalizerMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalOrderCreatorMock = $this->createMock(PaypalOrderCreatorInterface::class);
        $this->expressOrderFinalizerMock = $this->createMock(ExpressOrderFinalizerInterface::class);
    }

    public function testExpandRedirectsToPaypalApproveLink(): void
    {
        // Arrange
        $this->paypalOrderCreatorMock->expects($this->once())
            ->method('createOrder')
            ->with($this->callback(fn (PaypalCreateOrderRequestTransfer $request): bool => $request->getIdSalesOrder() === 10
                && $request->getOrderReference() === 'DE--10'
                && $request->getReturnUrl() === 'https://shop.local/paypal/return'
                && $request->getCancelUrl() === 'https://shop.local/paypal/cancel'
                && $request->getLocale() === 'de_DE'))
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setApproveUrl(static::APPROVE_URL));

        // Act
        $checkoutResponseTransfer = $this->createExpander()->expandWithPaypalRedirect($this->createQuote('paypal'), $this->createCheckoutResponse());

        // Assert
        $this->assertTrue($checkoutResponseTransfer->getIsSuccess());
        $this->assertTrue($checkoutResponseTransfer->getIsExternalRedirect());
        $this->assertSame(static::APPROVE_URL, $checkoutResponseTransfer->getRedirectUrl());
    }

    public function testExpandFailsCheckoutWhenPaypalOrderCannotBeCreated(): void
    {
        // Arrange
        $this->paypalOrderCreatorMock->method('createOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(false));

        // Act
        $checkoutResponseTransfer = $this->createExpander()->expandWithPaypalRedirect($this->createQuote('paypal'), $this->createCheckoutResponse());

        // Assert
        $this->assertFalse($checkoutResponseTransfer->getIsSuccess());
        $this->assertNotTrue($checkoutResponseTransfer->getIsExternalRedirect());
        $this->assertSame('paypal.checkout.error.create-order', $checkoutResponseTransfer->getErrors()[0]->getMessage());
    }

    /**
     * @dataProvider unexpectedApproveUrlDataProvider
     */
    public function testExpandRejectsApproveLinksOutsidePaypal(string $approveUrl): void
    {
        // Arrange
        $this->paypalOrderCreatorMock->method('createOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setApproveUrl($approveUrl));

        // Act
        $checkoutResponseTransfer = $this->createExpander()->expandWithPaypalRedirect($this->createQuote('paypal'), $this->createCheckoutResponse());

        // Assert
        $this->assertFalse($checkoutResponseTransfer->getIsSuccess());
        $this->assertNull($checkoutResponseTransfer->getRedirectUrl());
    }

    /**
     * @return array<string, array{string}>
     */
    public function unexpectedApproveUrlDataProvider(): array
    {
        return [
            'foreign host' => ['https://evil.example/checkoutnow?token=ORDER-1'],
            'look-alike host' => ['https://www.paypal.com.evil.example/checkoutnow'],
            'plain http' => ['http://www.paypal.com/checkoutnow?token=ORDER-1'],
        ];
    }

    public function testExpandFailsCheckoutWhenCreatingThePaypalOrderThrows(): void
    {
        // Arrange
        $this->paypalOrderCreatorMock->method('createOrder')->willThrowException(new RuntimeException('Unexpected'));

        // Act
        $checkoutResponseTransfer = $this->createExpander()->expandWithPaypalRedirect($this->createQuote('paypal'), $this->createCheckoutResponse());

        // Assert
        $this->assertFalse($checkoutResponseTransfer->getIsSuccess());
        $this->assertNull($checkoutResponseTransfer->getRedirectUrl());
        $this->assertSame('paypal.checkout.error.create-order', $checkoutResponseTransfer->getErrors()[0]->getMessage());
    }

    public function testExpandIgnoresOtherPaymentMethods(): void
    {
        // Arrange
        $this->paypalOrderCreatorMock->expects($this->never())->method('createOrder');

        // Act
        $checkoutResponseTransfer = $this->createExpander()->expandWithPaypalRedirect($this->createQuote('dummyPaymentInvoice'), $this->createCheckoutResponse());

        // Assert
        $this->assertTrue($checkoutResponseTransfer->getIsSuccess());
    }

    public function testExpandIgnoresFailedCheckouts(): void
    {
        // Arrange
        $this->paypalOrderCreatorMock->expects($this->never())->method('createOrder');

        // Act
        $this->createExpander()->expandWithPaypalRedirect($this->createQuote('paypal'), $this->createCheckoutResponse()->setIsSuccess(false));
    }

    public function testExpandFinalizesExpressOrderAndRedirectsToReturnUrl(): void
    {
        // Arrange
        $this->paypalOrderCreatorMock->expects($this->never())->method('createOrder');
        $this->expressOrderFinalizerMock->expects($this->once())
            ->method('finalizeExpressOrder')
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true));
        $quoteTransfer = $this->createQuote('paypal');
        $quoteTransfer->getPaymentOrFail()->getPaypalOrFail()->setPaypalOrderId('ORDER-EXPRESS');

        // Act
        $checkoutResponseTransfer = $this->createExpander()->expandWithPaypalRedirect($quoteTransfer, $this->createCheckoutResponse());

        // Assert
        $this->assertTrue($checkoutResponseTransfer->getIsSuccess());
        $this->assertTrue($checkoutResponseTransfer->getIsExternalRedirect());
        $this->assertSame('https://shop.local/paypal/return?token=ORDER-EXPRESS', $checkoutResponseTransfer->getRedirectUrl());
    }

    public function testExpandRedirectsExpressCheckoutToReturnUrlWhenFinalizationFails(): void
    {
        // Arrange
        $this->expressOrderFinalizerMock->method('finalizeExpressOrder')->willThrowException(new RuntimeException('Unexpected'));
        $quoteTransfer = $this->createQuote('paypal');
        $quoteTransfer->getPaymentOrFail()->getPaypalOrFail()->setPaypalOrderId('ORDER-EXPRESS')->setReturnUrl('https://shop.local/paypal/return?x=1');

        // Act
        $checkoutResponseTransfer = $this->createExpander()->expandWithPaypalRedirect($quoteTransfer, $this->createCheckoutResponse());

        // Assert
        $this->assertTrue($checkoutResponseTransfer->getIsSuccess());
        $this->assertSame('https://shop.local/paypal/return?x=1&token=ORDER-EXPRESS', $checkoutResponseTransfer->getRedirectUrl());
    }

    public function testExpandUsesConfiguredUrlsAndRequestLocaleForHeadlessCheckouts(): void
    {
        // Arrange
        $quoteTransfer = (new QuoteTransfer())->setPayment((new PaymentTransfer())->setPaymentSelection('paypal'));
        $this->paypalOrderCreatorMock->expects($this->once())
            ->method('createOrder')
            ->with($this->callback(fn (PaypalCreateOrderRequestTransfer $request): bool => $request->getReturnUrl() === 'https://frontend.local/paypal/return'
                && $request->getCancelUrl() === 'https://frontend.local/paypal/cancel'
                && $request->getLocale() === 'en_US'))
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setApproveUrl(static::APPROVE_URL));

        $paypalConfigMock = $this->getMockBuilder(PaypalConfig::class)->onlyMethods(['getDefaultReturnUrl', 'getDefaultCancelUrl'])->getMock();
        $paypalConfigMock->method('getDefaultReturnUrl')->willReturn('https://frontend.local/paypal/return');
        $paypalConfigMock->method('getDefaultCancelUrl')->willReturn('https://frontend.local/paypal/cancel');

        // Act
        $checkoutResponseTransfer = $this->createExpander($paypalConfigMock)->expandWithPaypalRedirect($quoteTransfer, $this->createCheckoutResponse());

        // Assert
        $this->assertSame(static::APPROVE_URL, $checkoutResponseTransfer->getRedirectUrl());
    }

    protected function createExpander(?PaypalConfig $paypalConfig = null): CheckoutResponseExpander
    {
        $localeFacadeMock = $this->createMock(LocaleFacadeInterface::class);
        $localeFacadeMock->method('getCurrentLocaleName')->willReturn('en_US');

        return new CheckoutResponseExpander(
            $this->paypalOrderCreatorMock,
            $this->expressOrderFinalizerMock,
            $paypalConfig ?? new PaypalConfig(),
            $localeFacadeMock,
        );
    }

    protected function createQuote(string $paymentSelection): QuoteTransfer
    {
        return (new QuoteTransfer())->setPayment(
            (new PaymentTransfer())
                ->setPaymentSelection($paymentSelection)
                ->setPaypal((new PaypalPaymentTransfer())
                    ->setReturnUrl('https://shop.local/paypal/return')
                    ->setCancelUrl('https://shop.local/paypal/cancel')
                    ->setLocale('de_DE')),
        );
    }

    protected function createCheckoutResponse(): CheckoutResponseTransfer
    {
        return (new CheckoutResponseTransfer())
            ->setIsSuccess(true)
            ->setSaveOrder((new SaveOrderTransfer())->setIdSalesOrder(10)->setOrderReference('DE--10'));
    }
}
