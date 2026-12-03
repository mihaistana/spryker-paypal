<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Webhook;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalWebhookEventTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentSynchronizerInterface;
use MihaiStana\Zed\Paypal\Business\Webhook\WebhookEventParser;
use MihaiStana\Zed\Paypal\Business\Webhook\WebhookProcessor;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalEntityManagerInterface;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Webhook
 * @group WebhookProcessorTest
 */
class WebhookProcessorTest extends Unit
{
    protected const string RAW_BODY = '{"id":"WH-1","event_type":"CHECKOUT.ORDER.APPROVED","resource_type":"checkout-order","resource":{"id":"ORDER-1"}}';

    protected PaypalApiInterface&MockObject $paypalApiMock;

    protected PaypalPaymentSynchronizerInterface&MockObject $paypalPaymentSynchronizerMock;

    protected PaypalRepositoryInterface&MockObject $paypalRepositoryMock;

    protected PaypalEntityManagerInterface&MockObject $paypalEntityManagerMock;

    protected ?PaypalWebhookEventTransfer $updatedPaypalWebhookEventTransfer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalApiMock = $this->createMock(PaypalApiInterface::class);
        $this->paypalPaymentSynchronizerMock = $this->createMock(PaypalPaymentSynchronizerInterface::class);
        $this->paypalRepositoryMock = $this->createMock(PaypalRepositoryInterface::class);
        $this->paypalEntityManagerMock = $this->createMock(PaypalEntityManagerInterface::class);
        $this->paypalEntityManagerMock->method('createWebhookEvent')->willReturnCallback(
            fn (PaypalWebhookEventTransfer $paypalWebhookEventTransfer): PaypalWebhookEventTransfer => (clone $paypalWebhookEventTransfer)->setIdPaypalWebhookEvent(7),
        );
        $this->paypalEntityManagerMock->method('updateWebhookEventStatus')->willReturnCallback(
            function (PaypalWebhookEventTransfer $paypalWebhookEventTransfer): void {
                $this->updatedPaypalWebhookEventTransfer = $paypalWebhookEventTransfer;
            },
        );
    }

    public function testProcessWebhookSynchronizesPaymentOfVerifiedEvent(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(true);
        $this->paypalPaymentSynchronizerMock->expects($this->once())
            ->method('synchronizePayment')
            ->with($this->callback(fn (PaypalPaymentCriteriaTransfer $criteria): bool => $criteria->getPaypalOrderId() === 'ORDER-1'))
            ->willReturn(new PaypalPaymentTransfer());

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor()->processWebhook($this->createRequest());

        // Assert
        $this->assertTrue($paypalWebhookResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_PROCESSED, $paypalWebhookResponseTransfer->getStatus());
        $this->assertSame(7, $this->getUpdatedEvent()->getIdPaypalWebhookEvent());
    }

    public function testProcessWebhookRejectsInvalidSignatureWithoutStoringTheEvent(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(false);
        $this->paypalEntityManagerMock->expects($this->never())->method('createWebhookEvent');
        $this->paypalPaymentSynchronizerMock->expects($this->never())->method('synchronizePayment');

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor()->processWebhook($this->createRequest());

        // Assert
        $this->assertFalse($paypalWebhookResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_INVALID_SIGNATURE, $paypalWebhookResponseTransfer->getStatus());
    }

    public function testProcessWebhookRejectsEventsWhenWebhookIdIsNotConfigured(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('verifyWebhookSignature');

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor('')->processWebhook($this->createRequest());

        // Assert
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_NOT_CONFIGURED, $paypalWebhookResponseTransfer->getStatus());
    }

    public function testProcessWebhookSkipsAlreadyProcessedEvents(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(true);
        $this->paypalRepositoryMock->method('findWebhookEventByEventId')->willReturn(
            (new PaypalWebhookEventTransfer())->setIdPaypalWebhookEvent(3)->setStatus(PaypalConfig::WEBHOOK_STATUS_PROCESSED),
        );
        $this->paypalPaymentSynchronizerMock->expects($this->never())->method('synchronizePayment');

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor()->processWebhook($this->createRequest());

        // Assert
        $this->assertTrue($paypalWebhookResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_DUPLICATE, $paypalWebhookResponseTransfer->getStatus());
    }

    public function testProcessWebhookTreatsConcurrentInsertAsDuplicate(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(true);
        $paypalEntityManagerMock = $this->createMock(PaypalEntityManagerInterface::class);
        $paypalEntityManagerMock->method('createWebhookEvent')->willReturn(null);
        $this->paypalEntityManagerMock = $paypalEntityManagerMock;
        $this->paypalPaymentSynchronizerMock->expects($this->never())->method('synchronizePayment');

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor()->processWebhook($this->createRequest());

        // Assert
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_DUPLICATE, $paypalWebhookResponseTransfer->getStatus());
    }

    public function testProcessWebhookRetriesPreviouslyFailedEvents(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(true);
        $this->paypalRepositoryMock->method('findWebhookEventByEventId')->willReturn(
            (new PaypalWebhookEventTransfer())->setIdPaypalWebhookEvent(3)->setStatus(PaypalConfig::WEBHOOK_STATUS_FAILED),
        );
        $this->paypalEntityManagerMock->expects($this->never())->method('createWebhookEvent');
        $this->paypalPaymentSynchronizerMock->expects($this->once())->method('synchronizePayment')->willReturn(new PaypalPaymentTransfer());

        // Act
        $this->createProcessor()->processWebhook($this->createRequest());

        // Assert
        $this->assertSame(3, $this->getUpdatedEvent()->getIdPaypalWebhookEvent());
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_PROCESSED, $this->getUpdatedEvent()->getStatus());
    }

    public function testProcessWebhookIgnoresEventsOfUnknownOrders(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(true);
        $this->paypalPaymentSynchronizerMock->method('synchronizePayment')->willReturn(null);

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor()->processWebhook($this->createRequest());

        // Assert
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_IGNORED, $paypalWebhookResponseTransfer->getStatus());
    }

    public function testProcessWebhookIgnoresUnhandledEventTypes(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(true);
        $this->paypalPaymentSynchronizerMock->expects($this->never())->method('synchronizePayment');

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor()->processWebhook(
            $this->createRequest()->setRawBody('{"id":"WH-9","event_type":"CUSTOMER.DISPUTE.CREATED","resource":{"id":"PP-D-1"}}'),
        );

        // Assert
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_IGNORED, $paypalWebhookResponseTransfer->getStatus());
    }

    public function testProcessWebhookMarksEventFailedInsteadOfThrowing(): void
    {
        // Arrange
        $this->paypalApiMock->method('verifyWebhookSignature')->willReturn(true);
        $this->paypalPaymentSynchronizerMock->method('synchronizePayment')->willThrowException(new RuntimeException('Database is gone'));

        // Act
        $paypalWebhookResponseTransfer = $this->createProcessor()->processWebhook($this->createRequest());

        // Assert
        $this->assertFalse($paypalWebhookResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_FAILED, $this->getUpdatedEvent()->getStatus());
        $this->assertSame('Database is gone', $this->getUpdatedEvent()->getErrorMessage());
    }

    protected function createProcessor(string $webhookId = 'WEBHOOK-1'): WebhookProcessor
    {
        $paypalConfigMock = $this->getMockBuilder(PaypalConfig::class)->onlyMethods(['getWebhookId'])->getMock();
        $paypalConfigMock->method('getWebhookId')->willReturn($webhookId);

        return new WebhookProcessor(
            new WebhookEventParser(),
            $this->paypalApiMock,
            $this->paypalPaymentSynchronizerMock,
            $this->paypalRepositoryMock,
            $this->paypalEntityManagerMock,
            $paypalConfigMock,
        );
    }

    protected function createRequest(): PaypalWebhookRequestTransfer
    {
        return (new PaypalWebhookRequestTransfer())
            ->setRawBody(static::RAW_BODY)
            ->setAuthAlgo('SHA256withRSA')
            ->setCertUrl('https://api-m.sandbox.paypal.com/v1/notifications/certs/CERT-1')
            ->setTransmissionId('TRANSMISSION-1')
            ->setTransmissionSig('c2lnbmF0dXJl')
            ->setTransmissionTime('2026-12-01T08:00:00Z');
    }

    protected function getUpdatedEvent(): PaypalWebhookEventTransfer
    {
        $this->assertNotNull($this->updatedPaypalWebhookEventTransfer, 'The webhook event was not updated.');

        return $this->updatedPaypalWebhookEventTransfer;
    }
}
