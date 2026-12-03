<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Payment;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalCaptureRequestTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\AuthorizationCapturer;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapper;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentStatusResolver;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Payment
 * @group AuthorizationCapturerTest
 */
class AuthorizationCapturerTest extends Unit
{
    protected PaypalApiInterface&MockObject $paypalApiMock;

    protected ?PaypalPaymentTransfer $savedPaypalPaymentTransfer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalApiMock = $this->createMock(PaypalApiInterface::class);
    }

    public function testCaptureAuthorizationCapturesFullAmountWithFinalCapture(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->once())
            ->method('captureAuthorization')
            ->with($this->callback(fn (PaypalCaptureRequestTransfer $request): bool => $request->getAmount() === null
                && $request->getIsFinalCapture() === true
                && $request->getRequestId() === 'capture-authorization-AUTH-1'))
            ->willReturn((new PaypalTransactionResponseTransfer())->setIsSuccessful(true)->setId('CAPTURE-1')->setStatus('COMPLETED'));

        // Act
        $paypalTransactionResponseTransfer = $this->createCapturer($this->createPayment())->captureAuthorization(new PaypalPaymentCriteriaTransfer());

        // Assert
        $this->assertTrue($paypalTransactionResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CAPTURED, $this->getSavedPayment()->getStatus());
        $this->assertSame('CAPTURE-1', $this->getSavedPayment()->getCaptureId());
        $this->assertSame(5000, $this->getSavedPayment()->getAmountCaptured());
    }

    public function testCaptureAuthorizationIsIdempotentForCapturedPayment(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('captureAuthorization');

        // Act
        $paypalTransactionResponseTransfer = $this->createCapturer(
            $this->createPayment()->setStatus(PaypalConfig::PAYMENT_STATUS_CAPTURED)->setCaptureId('CAPTURE-1'),
        )->captureAuthorization(new PaypalPaymentCriteriaTransfer());

        // Assert
        $this->assertTrue($paypalTransactionResponseTransfer->getIsSuccessful());
        $this->assertSame('CAPTURE-1', $paypalTransactionResponseTransfer->getId());
    }

    public function testCaptureAuthorizationMarksCaptureFailedOnUnprocessableEntity(): void
    {
        // Arrange
        $this->paypalApiMock->method('captureAuthorization')->willReturn($this->createErrorResponse(422));

        // Act
        $this->createCapturer($this->createPayment())->captureAuthorization(new PaypalPaymentCriteriaTransfer());

        // Assert
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED, $this->getSavedPayment()->getStatus());
    }

    public function testCaptureAuthorizationKeepsStatusOnTransportErrorSoItCanBeRetried(): void
    {
        // Arrange
        $this->paypalApiMock->method('captureAuthorization')->willReturn($this->createErrorResponse(0));

        // Act
        $this->createCapturer($this->createPayment())->captureAuthorization(new PaypalPaymentCriteriaTransfer());

        // Assert
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_AUTHORIZED, $this->getSavedPayment()->getStatus());
    }

    protected function createCapturer(PaypalPaymentTransfer $paypalPaymentTransfer): AuthorizationCapturer
    {
        $paypalRepositoryMock = $this->createMock(PaypalRepositoryInterface::class);
        $paypalRepositoryMock->method('findPayment')->willReturn($paypalPaymentTransfer);

        $paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $paymentWriterMock->method('savePayment')->willReturnCallback(function (PaypalPaymentTransfer $paypalPaymentTransfer): PaypalPaymentTransfer {
            $this->savedPaypalPaymentTransfer = $paypalPaymentTransfer;

            return $paypalPaymentTransfer;
        });

        return new AuthorizationCapturer(
            $this->paypalApiMock,
            $paypalRepositoryMock,
            new PaymentStatusResolver(),
            new PaymentTransactionMapper(),
            $paymentWriterMock,
        );
    }

    protected function createPayment(): PaypalPaymentTransfer
    {
        return (new PaypalPaymentTransfer())
            ->setIdPaypalPayment(1)
            ->setFkSalesOrder(10)
            ->setOrderReference('DE--1')
            ->setIntent('AUTHORIZE')
            ->setStatus(PaypalConfig::PAYMENT_STATUS_AUTHORIZED)
            ->setAuthorizationId('AUTH-1')
            ->setCurrencyCode('EUR')
            ->setAmount(5000)
            ->setAmountCaptured(0);
    }

    protected function createErrorResponse(int $httpStatusCode): PaypalTransactionResponseTransfer
    {
        return (new PaypalTransactionResponseTransfer())
            ->setIsSuccessful(false)
            ->setError((new PaypalApiErrorTransfer())->setHttpStatusCode($httpStatusCode)->setName('ERROR'));
    }

    protected function getSavedPayment(): PaypalPaymentTransfer
    {
        $this->assertNotNull($this->savedPaypalPaymentTransfer, 'The payment was not saved.');

        return $this->savedPaypalPaymentTransfer;
    }
}
