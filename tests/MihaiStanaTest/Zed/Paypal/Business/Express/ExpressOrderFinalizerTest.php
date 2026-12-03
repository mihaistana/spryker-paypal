<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Express;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalOrderPatchRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderFinalizer;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderRequestBuilderInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Express
 * @group ExpressOrderFinalizerTest
 */
class ExpressOrderFinalizerTest extends Unit
{
    protected PaypalApiInterface&MockObject $paypalApiMock;

    protected ?PaypalPaymentTransfer $savedPaypalPaymentTransfer = null;

    protected ?PaypalPaymentTransactionTransfer $savedPaypalPaymentTransactionTransfer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalApiMock = $this->createMock(PaypalApiInterface::class);
    }

    public function testFinalizeDoesNotPatchOrderApprovedForAnotherCart(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder('OTHER-CART'));
        $this->paypalApiMock->expects($this->never())->method('patchOrder');

        // Act
        $paypalOrderResponseTransfer = $this->createFinalizer()->finalizeExpressOrder($this->createQuote()->setUuid('CART-1'), $this->createSaveOrder());

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame(ExpressOrderFinalizer::ERROR_NAME_ORDER_MISMATCH, $paypalOrderResponseTransfer->getErrorOrFail()->getName());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CREATE_FAILED, $this->getSavedPayment()->getStatus());
    }

    public function testFinalizePatchesOrderOfHeadlessCart(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder('CART-1'));
        $this->paypalApiMock->expects($this->once())->method('patchOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true));

        // Act
        $paypalOrderResponseTransfer = $this->createFinalizer()->finalizeExpressOrder($this->createQuote()->setUuid('CART-1'), $this->createSaveOrder());

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
    }

    public function testFinalizePatchesOrderWithFinalAmountAndMarksPaymentCreated(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder(null));
        $this->paypalApiMock->expects($this->once())
            ->method('patchOrder')
            ->with($this->callback(fn (PaypalOrderPatchRequestTransfer $request): bool => $request->getPaypalOrderId() === 'ORDER-EXPRESS-1'
                && $request->getOrderOrFail()->getTotalAmount() === 3180
                && $request->getOrderOrFail()->getInvoiceId() === 'DE--10'))
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setPaypalOrderId('ORDER-EXPRESS-1'));

        // Act
        $paypalOrderResponseTransfer = $this->createFinalizer()->finalizeExpressOrder($this->createQuote(), $this->createSaveOrder());

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CREATED, $this->getSavedPayment()->getStatus());
        $this->assertSame(3180, $this->getSavedPayment()->getAmount());
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-EXPRESS-1', $this->getSavedPayment()->getApproveUrl());
        $this->assertSame(PaypalConfig::TRANSACTION_TYPE_PATCH_ORDER, $this->getSavedTransaction()->getType());
        $this->assertTrue($this->getSavedTransaction()->getIsSuccessful());
    }

    public function testFinalizeMarksPaymentFailedWhenPatchFails(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder(null));
        $this->paypalApiMock->method('patchOrder')->willReturn(
            (new PaypalOrderResponseTransfer())->setIsSuccessful(false)->setError((new PaypalApiErrorTransfer())->setName('UNPROCESSABLE_ENTITY')),
        );

        // Act
        $paypalOrderResponseTransfer = $this->createFinalizer()->finalizeExpressOrder($this->createQuote(), $this->createSaveOrder());

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CREATE_FAILED, $this->getSavedPayment()->getStatus());
        $this->assertSame('UNPROCESSABLE_ENTITY', $this->getSavedTransaction()->getErrorOrFail()->getName());
    }

    protected function createFinalizer(): ExpressOrderFinalizer
    {
        $paypalOrderRequestBuilderMock = $this->createMock(PaypalOrderRequestBuilderInterface::class);
        $paypalOrderRequestBuilderMock->method('build')->willReturn(
            (new PaypalOrderRequestTransfer())->setTotalAmount(3180)->setCurrencyCode('EUR')->setInvoiceId('DE--10'),
        );

        $paypalRepositoryMock = $this->createMock(PaypalRepositoryInterface::class);
        $paypalRepositoryMock->method('findPayment')->willReturn(
            (new PaypalPaymentTransfer())->setIdPaypalPayment(1)->setFkSalesOrder(10)->setPaypalOrderId('ORDER-EXPRESS-1')->setStatus(PaypalConfig::PAYMENT_STATUS_NEW)->setAmount(2590),
        );

        $paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $paymentWriterMock->method('savePayment')->willReturnCallback(
            function (PaypalPaymentTransfer $paypalPaymentTransfer, ?PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer = null): PaypalPaymentTransfer {
                $this->savedPaypalPaymentTransfer = $paypalPaymentTransfer;
                $this->savedPaypalPaymentTransactionTransfer = $paypalPaymentTransactionTransfer;

                return $paypalPaymentTransfer;
            },
        );

        return new ExpressOrderFinalizer($paypalOrderRequestBuilderMock, $this->paypalApiMock, $paypalRepositoryMock, $paymentWriterMock, new PaypalConfig());
    }

    protected function createQuote(): QuoteTransfer
    {
        return (new QuoteTransfer())->setPayment(
            (new PaymentTransfer())->setPaymentSelection('paypal')->setPaypal((new PaypalPaymentTransfer())->setPaypalOrderId('ORDER-EXPRESS-1')),
        );
    }

    protected function createApprovedOrder(?string $customId): PaypalOrderResponseTransfer
    {
        return (new PaypalOrderResponseTransfer())
            ->setIsSuccessful(true)
            ->setPaypalOrderId('ORDER-EXPRESS-1')
            ->setStatus('APPROVED')
            ->setCustomId($customId);
    }

    protected function createSaveOrder(): SaveOrderTransfer
    {
        return (new SaveOrderTransfer())->setIdSalesOrder(10)->setOrderReference('DE--10');
    }

    protected function getSavedPayment(): PaypalPaymentTransfer
    {
        $this->assertNotNull($this->savedPaypalPaymentTransfer, 'The payment was not saved.');

        return $this->savedPaypalPaymentTransfer;
    }

    protected function getSavedTransaction(): PaypalPaymentTransactionTransfer
    {
        $this->assertNotNull($this->savedPaypalPaymentTransactionTransfer, 'No transaction was saved.');

        return $this->savedPaypalPaymentTransactionTransfer;
    }
}
