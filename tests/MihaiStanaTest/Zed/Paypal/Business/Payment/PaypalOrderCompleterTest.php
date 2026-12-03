<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Payment;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapper;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentStatusResolver;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalOrderCompleter;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentExpander;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Payment
 * @group PaypalOrderCompleterTest
 */
class PaypalOrderCompleterTest extends Unit
{
    protected const string PAYPAL_ORDER_ID = '5O190127TN364715T';

    protected PaypalApiInterface&MockObject $paypalApiMock;

    protected PaymentWriterInterface&MockObject $paymentWriterMock;

    protected ?PaypalPaymentTransfer $savedPaypalPaymentTransfer = null;

    protected ?PaypalPaymentTransactionTransfer $savedPaypalPaymentTransactionTransfer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalApiMock = $this->createMock(PaypalApiInterface::class);
        $this->paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $this->paymentWriterMock->method('savePayment')->willReturnCallback(
            function (PaypalPaymentTransfer $paypalPaymentTransfer, ?PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer = null): PaypalPaymentTransfer {
                $this->savedPaypalPaymentTransfer = $paypalPaymentTransfer;
                $this->savedPaypalPaymentTransactionTransfer = $paypalPaymentTransactionTransfer;

                return $paypalPaymentTransfer;
            },
        );
    }

    public function testCompleteOrderCapturesOrderWithIdempotencyKey(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->once())
            ->method('captureOrder')
            ->with($this->callback(fn (PaypalOrderActionRequestTransfer $request): bool => $request->getRequestId() === 'capture-order-' . static::PAYPAL_ORDER_ID))
            ->willReturn((new PaypalOrderResponseTransfer())
                ->setIsSuccessful(true)
                ->setPaypalOrderId(static::PAYPAL_ORDER_ID)
                ->setStatus('COMPLETED')
                ->setCaptureId('CAPTURE-1')
                ->setCaptureStatus('COMPLETED')
                ->setPayerId('PAYER-1'));
        $this->paypalApiMock->expects($this->never())->method('authorizeOrder');

        // Act
        $paypalOrderResponseTransfer = $this->createCompleter($this->createPayment('CAPTURE'))->completeOrder($this->createCriteria());

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CAPTURED, $this->getSavedPayment()->getStatus());
        $this->assertSame('CAPTURE-1', $this->getSavedPayment()->getCaptureId());
        $this->assertSame(2590, $this->getSavedPayment()->getAmountCaptured());
        $this->assertSame(PaypalConfig::TRANSACTION_TYPE_CAPTURE, $this->getSavedTransaction()->getType());
        $this->assertSame('CAPTURE-1', $this->getSavedTransaction()->getPaypalResourceId());
    }

    public function testCompleteOrderAuthorizesOrderForAuthorizeIntent(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->once())
            ->method('authorizeOrder')
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setAuthorizationId('AUTH-1')->setAuthorizationStatus('CREATED'));
        $this->paypalApiMock->expects($this->never())->method('captureOrder');

        // Act
        $this->createCompleter($this->createPayment('AUTHORIZE'))->completeOrder($this->createCriteria());

        // Assert
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_AUTHORIZED, $this->getSavedPayment()->getStatus());
        $this->assertSame('AUTH-1', $this->getSavedPayment()->getAuthorizationId());
        $this->assertSame(0, $this->getSavedPayment()->getAmountCaptured());
    }

    public function testCompleteOrderDoesNotCallPaypalWhenPaymentIsAlreadyCompleted(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('captureOrder');
        $this->paymentWriterMock->expects($this->never())->method('savePayment');
        $paypalPaymentTransfer = $this->createPayment('CAPTURE')->setStatus(PaypalConfig::PAYMENT_STATUS_CAPTURED)->setCaptureId('CAPTURE-1');

        // Act
        $paypalOrderResponseTransfer = $this->createCompleter($paypalPaymentTransfer)->completeOrder($this->createCriteria());

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame('CAPTURE-1', $paypalOrderResponseTransfer->getCaptureId());
    }

    public function testCompleteOrderKeepsStatusWhenInstrumentIsDeclined(): void
    {
        // Arrange
        $this->paypalApiMock->method('captureOrder')->willReturn($this->createErrorResponse(422, 'INSTRUMENT_DECLINED The instrument presented was declined.'));

        // Act
        $paypalOrderResponseTransfer = $this->createCompleter($this->createPayment('CAPTURE'))->completeOrder($this->createCriteria());

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertTrue($paypalOrderResponseTransfer->getIsRecoverable());
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=' . static::PAYPAL_ORDER_ID, $paypalOrderResponseTransfer->getApproveUrl());
        $this->assertSame('DE--10', $paypalOrderResponseTransfer->getOrderReference());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CREATED, $this->getSavedPayment()->getStatus());
        $this->assertFalse($this->getSavedTransaction()->getIsSuccessful());
    }

    public function testCompleteOrderKeepsStatusOnTransportError(): void
    {
        // Arrange
        $this->paypalApiMock->method('captureOrder')->willReturn($this->createErrorResponse(0, null));

        // Act
        $this->createCompleter($this->createPayment('CAPTURE'))->completeOrder($this->createCriteria());

        // Assert
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CREATED, $this->getSavedPayment()->getStatus());
    }

    public function testCompleteOrderMarksPaymentFailedOnFinalError(): void
    {
        // Arrange
        $this->paypalApiMock->method('captureOrder')->willReturn($this->createErrorResponse(422, 'COMPLIANCE_VIOLATION Transaction cannot be processed.'));

        // Act
        $paypalOrderResponseTransfer = $this->createCompleter($this->createPayment('CAPTURE'))->completeOrder($this->createCriteria());

        // Assert
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED, $this->getSavedPayment()->getStatus());
        $this->assertFalse($paypalOrderResponseTransfer->getIsRecoverable());
    }

    public function testCompleteOrderSynchronizesWhenOrderWasAlreadyCaptured(): void
    {
        // Arrange
        $this->paypalApiMock->method('captureOrder')->willReturn($this->createErrorResponse(422, 'ORDER_ALREADY_CAPTURED Order already captured.'));
        $this->paypalApiMock->expects($this->once())
            ->method('getOrder')
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setStatus('COMPLETED')->setCaptureId('CAPTURE-1')->setCaptureStatus('COMPLETED'));

        // Act
        $paypalOrderResponseTransfer = $this->createCompleter($this->createPayment('CAPTURE'))->completeOrder($this->createCriteria());

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CAPTURED, $this->getSavedPayment()->getStatus());
    }

    public function testCompleteOrderReturnsErrorWhenPaymentIsUnknown(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('captureOrder');

        // Act
        $paypalOrderResponseTransfer = $this->createCompleter(null)->completeOrder($this->createCriteria());

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalOrderCompleter::ERROR_NAME_PAYMENT_NOT_FOUND, $paypalOrderResponseTransfer->getErrorOrFail()->getName());
    }

    /**
     * @dataProvider notCompletableStatusDataProvider
     */
    public function testCompleteOrderNeverChargesPaymentsThatAreNotCompletable(string $status): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('captureOrder');
        $this->paypalApiMock->expects($this->never())->method('authorizeOrder');

        // Act
        $paypalOrderResponseTransfer = $this->createCompleter($this->createPayment('CAPTURE')->setStatus($status))->completeOrder($this->createCriteria());

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertFalse($paypalOrderResponseTransfer->getIsRecoverable());
        $this->assertSame('PAYMENT_FAILED', $paypalOrderResponseTransfer->getErrorOrFail()->getName());
        $this->assertSame('DE--10', $paypalOrderResponseTransfer->getOrderReference());
    }

    /**
     * @return array<string, array{string}>
     */
    public function notCompletableStatusDataProvider(): array
    {
        return [
            'express payment without amount update' => [PaypalConfig::PAYMENT_STATUS_NEW],
            'failed express update' => [PaypalConfig::PAYMENT_STATUS_CREATE_FAILED],
            'failed capture' => [PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED],
        ];
    }

    protected function createCompleter(?PaypalPaymentTransfer $paypalPaymentTransfer): PaypalOrderCompleter
    {
        $paypalRepositoryMock = $this->createMock(PaypalRepositoryInterface::class);
        $paypalRepositoryMock->method('findPayment')->willReturn($paypalPaymentTransfer);

        return new PaypalOrderCompleter(
            $this->paypalApiMock,
            $paypalRepositoryMock,
            new PaypalPaymentExpander(new PaymentStatusResolver()),
            new PaymentTransactionMapper(),
            $this->paymentWriterMock,
        );
    }

    protected function createPayment(string $intent): PaypalPaymentTransfer
    {
        return (new PaypalPaymentTransfer())
            ->setIdPaypalPayment(1)
            ->setFkSalesOrder(10)
            ->setPaypalOrderId(static::PAYPAL_ORDER_ID)
            ->setOrderReference('DE--10')
            ->setApproveUrl('https://www.sandbox.paypal.com/checkoutnow?token=' . static::PAYPAL_ORDER_ID)
            ->setIntent($intent)
            ->setStatus(PaypalConfig::PAYMENT_STATUS_CREATED)
            ->setCurrencyCode('EUR')
            ->setAmount(2590)
            ->setAmountCaptured(0)
            ->setAmountRefunded(0);
    }

    protected function createCriteria(): PaypalPaymentCriteriaTransfer
    {
        return (new PaypalPaymentCriteriaTransfer())->setIdSalesOrder(10);
    }

    protected function createErrorResponse(int $httpStatusCode, ?string $issue): PaypalOrderResponseTransfer
    {
        $paypalApiErrorTransfer = (new PaypalApiErrorTransfer())->setHttpStatusCode($httpStatusCode)->setName('UNPROCESSABLE_ENTITY');

        if ($issue !== null) {
            $paypalApiErrorTransfer->addIssue($issue);
        }

        return (new PaypalOrderResponseTransfer())->setIsSuccessful(false)->setError($paypalApiErrorTransfer);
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
