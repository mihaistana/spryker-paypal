<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Payment;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentRequestTransfer;
use MihaiStana\Zed\Paypal\Business\Payment\OrderPaymentUpdater;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalOrderCompleter;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalOrderCompleterInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Payment
 * @group OrderPaymentUpdaterTest
 */
class OrderPaymentUpdaterTest extends Unit
{
    protected PaypalOrderCompleterInterface&MockObject $paypalOrderCompleterMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalOrderCompleterMock = $this->createMock(PaypalOrderCompleterInterface::class);
    }

    /**
     * @dataProvider isApplicableDataProvider
     *
     * @param array<mixed> $dataPayload
     */
    public function testIsApplicable(?string $paymentIdentifier, array $dataPayload, bool $expected): void
    {
        // Arrange
        $updateOrderPaymentRequestTransfer = (new UpdateOrderPaymentRequestTransfer())
            ->setPaymentIdentifier($paymentIdentifier)
            ->setDataPayload($dataPayload);

        // Act & Assert
        $this->assertSame($expected, $this->createUpdater()->isApplicable($updateOrderPaymentRequestTransfer));
    }

    /**
     * @return array<string, array{string|null, array<mixed>, bool}>
     */
    public function isApplicableDataProvider(): array
    {
        return [
            'list entry' => ['ORDER-1', [['provider' => 'Paypal']], true],
            'flat payload' => ['ORDER-1', ['provider' => 'paypal'], true],
            'other provider' => ['ORDER-1', [['provider' => 'OtherProvider']], false],
            'no provider' => ['ORDER-1', [], false],
            'no identifier' => [null, [['provider' => 'Paypal']], false],
        ];
    }

    public function testUpdateReportsCompletedPayment(): void
    {
        // Arrange
        $this->paypalOrderCompleterMock->expects($this->once())
            ->method('completeOrder')
            ->with($this->callback(fn (PaypalPaymentCriteriaTransfer $criteria): bool => $criteria->getPaypalOrderId() === 'ORDER-1'))
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setOrderReference('DE--1'));

        // Act
        $updateOrderPaymentResponseTransfer = $this->createUpdater()->updateOrderPayment($this->createRequest());

        // Assert
        $this->assertTrue($updateOrderPaymentResponseTransfer->getIsSuccessful());
        $this->assertSame('ORDER-1', $updateOrderPaymentResponseTransfer->getPaymentIdentifier());
        $this->assertSame(
            ['provider' => 'Paypal', 'orderReference' => 'DE--1', 'paymentStatus' => OrderPaymentUpdater::PAYMENT_STATUS_COMPLETED],
            $updateOrderPaymentResponseTransfer->getDataPayload(),
        );
    }

    public function testUpdateReportsDeclinedPaymentWithApproveUrl(): void
    {
        // Arrange
        $this->paypalOrderCompleterMock->method('completeOrder')->willReturn(
            (new PaypalOrderResponseTransfer())
                ->setIsSuccessful(false)
                ->setIsRecoverable(true)
                ->setApproveUrl('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1')
                ->setOrderReference('DE--1'),
        );

        // Act
        $dataPayload = $this->createUpdater()->updateOrderPayment($this->createRequest())->getDataPayload();

        // Assert
        $this->assertSame(OrderPaymentUpdater::PAYMENT_STATUS_DECLINED, $dataPayload['paymentStatus']);
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1', $dataPayload['approveUrl']);
    }

    public function testUpdateReportsFailedPaymentWithErrorName(): void
    {
        // Arrange
        $this->paypalOrderCompleterMock->method('completeOrder')->willReturn(
            (new PaypalOrderResponseTransfer())->setIsSuccessful(false)->setError((new PaypalApiErrorTransfer())->setName('UNPROCESSABLE_ENTITY')),
        );

        // Act
        $updateOrderPaymentResponseTransfer = $this->createUpdater()->updateOrderPayment($this->createRequest());

        // Assert
        $this->assertTrue($updateOrderPaymentResponseTransfer->getIsSuccessful());
        $this->assertSame(OrderPaymentUpdater::PAYMENT_STATUS_FAILED, $updateOrderPaymentResponseTransfer->getDataPayload()['paymentStatus']);
        $this->assertSame('UNPROCESSABLE_ENTITY', $updateOrderPaymentResponseTransfer->getDataPayload()['errorName']);
    }

    public function testUpdateIsNotSuccessfulForUnknownPayment(): void
    {
        // Arrange
        $this->paypalOrderCompleterMock->method('completeOrder')->willReturn(
            (new PaypalOrderResponseTransfer())->setIsSuccessful(false)->setError((new PaypalApiErrorTransfer())->setName(PaypalOrderCompleter::ERROR_NAME_PAYMENT_NOT_FOUND)),
        );

        // Act & Assert
        $this->assertFalse($this->createUpdater()->updateOrderPayment($this->createRequest())->getIsSuccessful());
    }

    protected function createUpdater(): OrderPaymentUpdater
    {
        return new OrderPaymentUpdater($this->paypalOrderCompleterMock, new PaypalConfig());
    }

    protected function createRequest(): UpdateOrderPaymentRequestTransfer
    {
        return (new UpdateOrderPaymentRequestTransfer())
            ->setPaymentIdentifier('ORDER-1')
            ->setDataPayload([['provider' => 'Paypal']]);
    }
}
