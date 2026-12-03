<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Payment;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapper;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentStatusResolver;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalOrderCompleterInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentExpander;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentSynchronizer;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Payment
 * @group PaypalPaymentSynchronizerTest
 */
class PaypalPaymentSynchronizerTest extends Unit
{
    protected PaypalApiInterface&MockObject $paypalApiMock;

    protected PaypalOrderCompleterInterface&MockObject $paypalOrderCompleterMock;

    protected PaymentWriterInterface&MockObject $paymentWriterMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalApiMock = $this->createMock(PaypalApiInterface::class);
        $this->paypalOrderCompleterMock = $this->createMock(PaypalOrderCompleterInterface::class);
        $this->paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $this->paymentWriterMock->method('savePayment')->willReturnArgument(0);
    }

    public function testSynchronizeCompletesApprovedOrderTheBuyerNeverReturnedFrom(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setStatus('APPROVED'));
        $this->paypalOrderCompleterMock->expects($this->once())->method('completeOrder');

        // Act
        $this->createSynchronizer($this->createPayment())->synchronizePayment($this->createCriteria());
    }

    public function testSynchronizeRecordsTransactionWhenStatusChanged(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn(
            (new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setStatus('COMPLETED')->setCaptureId('CAPTURE-1')->setCaptureStatus('COMPLETED'),
        );
        $this->paypalOrderCompleterMock->expects($this->never())->method('completeOrder');
        $this->paymentWriterMock->expects($this->once())
            ->method('savePayment')
            ->with(
                $this->callback(fn (PaypalPaymentTransfer $paypalPaymentTransfer): bool => $paypalPaymentTransfer->getStatus() === PaypalConfig::PAYMENT_STATUS_CAPTURED),
                $this->callback(fn (?PaypalPaymentTransactionTransfer $transaction): bool => $transaction?->getType() === PaypalConfig::TRANSACTION_TYPE_SYNC),
            );

        // Act
        $this->createSynchronizer($this->createPayment()->setStatus(PaypalConfig::PAYMENT_STATUS_CAPTURE_PENDING))->synchronizePayment($this->createCriteria());
    }

    public function testSynchronizeDoesNotRecordTransactionWhenNothingChanged(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setStatus('PAYER_ACTION_REQUIRED'));
        $this->paymentWriterMock->expects($this->once())->method('savePayment')->with($this->anything(), $this->isNull());

        // Act
        $this->createSynchronizer($this->createPayment())->synchronizePayment($this->createCriteria());
    }

    public function testSynchronizeSkipsVoidedPayments(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('getOrder');

        // Act
        $paypalPaymentTransfer = $this->createSynchronizer($this->createPayment()->setStatus(PaypalConfig::PAYMENT_STATUS_VOIDED))
            ->synchronizePayment($this->createCriteria());

        // Assert
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_VOIDED, $paypalPaymentTransfer?->getStatus());
    }

    public function testSynchronizeDoesNotCompleteFailedPaymentsOfApprovedOrders(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setStatus('APPROVED'));
        $this->paypalOrderCompleterMock->expects($this->never())->method('completeOrder');

        // Act
        $paypalPaymentTransfer = $this->createSynchronizer($this->createPayment()->setStatus(PaypalConfig::PAYMENT_STATUS_CREATE_FAILED))
            ->synchronizePayment($this->createCriteria());

        // Assert
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CREATE_FAILED, $paypalPaymentTransfer?->getStatus());
    }

    protected function createSynchronizer(PaypalPaymentTransfer $paypalPaymentTransfer): PaypalPaymentSynchronizer
    {
        $paypalRepositoryMock = $this->createMock(PaypalRepositoryInterface::class);
        $paypalRepositoryMock->method('findPayment')->willReturn($paypalPaymentTransfer);

        return new PaypalPaymentSynchronizer(
            $this->paypalApiMock,
            $paypalRepositoryMock,
            $this->paypalOrderCompleterMock,
            new PaypalPaymentExpander(new PaymentStatusResolver()),
            new PaymentTransactionMapper(),
            $this->paymentWriterMock,
        );
    }

    protected function createPayment(): PaypalPaymentTransfer
    {
        return (new PaypalPaymentTransfer())
            ->setIdPaypalPayment(1)
            ->setFkSalesOrder(10)
            ->setPaypalOrderId('ORDER-1')
            ->setIntent('CAPTURE')
            ->setStatus(PaypalConfig::PAYMENT_STATUS_CREATED)
            ->setCurrencyCode('EUR')
            ->setAmount(5000)
            ->setAmountCaptured(0);
    }

    protected function createCriteria(): PaypalPaymentCriteriaTransfer
    {
        return (new PaypalPaymentCriteriaTransfer())->setIdSalesOrder(10);
    }
}
