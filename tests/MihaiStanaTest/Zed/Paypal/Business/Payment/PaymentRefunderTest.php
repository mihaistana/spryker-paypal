<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Payment;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalRefundRequestTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\RefundTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapper;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentRefunder;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use Spryker\Zed\Refund\Business\RefundFacadeInterface;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Payment
 * @group PaymentRefunderTest
 */
class PaymentRefunderTest extends Unit
{
    protected PaypalApiInterface&MockObject $paypalApiMock;

    protected RefundFacadeInterface&MockObject $refundFacadeMock;

    protected ?PaypalPaymentTransfer $savedPaypalPaymentTransfer = null;

    /**
     * @var list<string>
     */
    protected array $requestIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalApiMock = $this->createMock(PaypalApiInterface::class);
        $this->refundFacadeMock = $this->createMock(RefundFacadeInterface::class);
    }

    public function testRefundPaymentRefundsPartialAmountAndSavesRefund(): void
    {
        // Arrange
        $this->mockSuccessfulRefund();
        $this->refundFacadeMock->expects($this->once())->method('saveRefund');

        // Act
        $paypalTransactionResponseTransfer = $this->createRefunder($this->createPayment())->refundPayment($this->createRefund(1500, [3, 1]));

        // Assert
        $this->assertTrue($paypalTransactionResponseTransfer->getIsSuccessful());
        $this->assertSame(1500, $this->getSavedPayment()->getAmountRefunded());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_PARTIALLY_REFUNDED, $this->getSavedPayment()->getStatus());
    }

    public function testRefundPaymentSetsRefundedWhenEverythingIsRefunded(): void
    {
        // Arrange
        $this->mockSuccessfulRefund();

        // Act
        $this->createRefunder($this->createPayment()->setAmountRefunded(1500))->refundPayment($this->createRefund(3500, [2]));

        // Assert
        $this->assertSame(5000, $this->getSavedPayment()->getAmountRefunded());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_REFUNDED, $this->getSavedPayment()->getStatus());
    }

    public function testRefundPaymentUsesStableIdempotencyKeyIndependentOfItemOrder(): void
    {
        // Arrange
        $this->mockSuccessfulRefund();

        // Act
        $this->createRefunder($this->createPayment())->refundPayment($this->createRefund(1500, [3, 1]));
        $this->createRefunder($this->createPayment())->refundPayment($this->createRefund(1500, [1, 3]));
        $this->createRefunder($this->createPayment())->refundPayment($this->createRefund(1500, [2]));

        // Assert
        $this->assertSame($this->requestIds[0], $this->requestIds[1]);
        $this->assertNotSame($this->requestIds[0], $this->requestIds[2]);
        $this->assertStringStartsWith('refund-CAPTURE-1-', $this->requestIds[0]);
    }

    public function testRefundPaymentDoesNotSaveRefundWhenPaypalFails(): void
    {
        // Arrange
        $this->paypalApiMock->method('refundCapture')->willReturn(
            (new PaypalTransactionResponseTransfer())->setIsSuccessful(false)->setError((new PaypalApiErrorTransfer())->setName('UNPROCESSABLE_ENTITY')),
        );
        $this->refundFacadeMock->expects($this->never())->method('saveRefund');

        // Act
        $paypalTransactionResponseTransfer = $this->createRefunder($this->createPayment())->refundPayment($this->createRefund(1500, [1]));

        // Assert
        $this->assertFalse($paypalTransactionResponseTransfer->getIsSuccessful());
        $this->assertSame(0, $this->getSavedPayment()->getAmountRefunded());
        $this->assertSame(PaypalConfig::PAYMENT_STATUS_CAPTURED, $this->getSavedPayment()->getStatus());
    }

    public function testRefundPaymentFailsWithoutCapture(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('refundCapture');

        // Act
        $paypalTransactionResponseTransfer = $this->createRefunder($this->createPayment()->setCaptureId(null))->refundPayment($this->createRefund(1500, [1]));

        // Assert
        $this->assertSame(PaymentRefunder::ERROR_NAME_CAPTURE_NOT_FOUND, $paypalTransactionResponseTransfer->getErrorOrFail()->getName());
    }

    protected function mockSuccessfulRefund(): void
    {
        $this->paypalApiMock->method('refundCapture')->willReturnCallback(
            function (PaypalRefundRequestTransfer $paypalRefundRequestTransfer): PaypalTransactionResponseTransfer {
                $this->requestIds[] = $paypalRefundRequestTransfer->getRequestIdOrFail();

                return (new PaypalTransactionResponseTransfer())->setIsSuccessful(true)->setId('REFUND-1')->setStatus('COMPLETED');
            },
        );
    }

    protected function createRefunder(PaypalPaymentTransfer $paypalPaymentTransfer): PaymentRefunder
    {
        $paypalRepositoryMock = $this->createMock(PaypalRepositoryInterface::class);
        $paypalRepositoryMock->method('findPayment')->willReturn($paypalPaymentTransfer);

        $paymentWriterMock = $this->createMock(PaymentWriterInterface::class);
        $paymentWriterMock->method('savePayment')->willReturnCallback(function (PaypalPaymentTransfer $paypalPaymentTransfer): PaypalPaymentTransfer {
            $this->savedPaypalPaymentTransfer = $paypalPaymentTransfer;

            return $paypalPaymentTransfer;
        });

        $currencyFacadeMock = $this->createMock(CurrencyFacadeInterface::class);
        $currencyFacadeMock->method('fromIsoCode')->willReturn((new CurrencyTransfer())->setCode('EUR')->setFractionDigits(2));

        return new PaymentRefunder(
            $this->paypalApiMock,
            $paypalRepositoryMock,
            new PaymentTransactionMapper(),
            $paymentWriterMock,
            $this->refundFacadeMock,
            $currencyFacadeMock,
        );
    }

    protected function createPayment(): PaypalPaymentTransfer
    {
        return (new PaypalPaymentTransfer())
            ->setIdPaypalPayment(1)
            ->setFkSalesOrder(10)
            ->setStatus(PaypalConfig::PAYMENT_STATUS_CAPTURED)
            ->setCaptureId('CAPTURE-1')
            ->setCurrencyCode('EUR')
            ->setAmount(5000)
            ->setAmountCaptured(5000)
            ->setAmountRefunded(0);
    }

    /**
     * @param list<int> $idSalesOrderItems
     */
    protected function createRefund(int $amount, array $idSalesOrderItems): RefundTransfer
    {
        $itemTransfers = array_map(fn (int $idSalesOrderItem): ItemTransfer => (new ItemTransfer())->setIdSalesOrderItem($idSalesOrderItem), $idSalesOrderItems);

        return (new RefundTransfer())
            ->setFkSalesOrder(10)
            ->setAmount($amount)
            ->setItems(new ArrayObject($itemTransfers));
    }

    protected function getSavedPayment(): PaypalPaymentTransfer
    {
        $this->assertNotNull($this->savedPaypalPaymentTransfer, 'The payment was not saved.');

        return $this->savedPaypalPaymentTransfer;
    }
}
