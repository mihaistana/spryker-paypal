<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Express;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalAddressTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderApprover;
use MihaiStana\Zed\Paypal\Business\Express\ExpressQuoteExpander;
use MihaiStana\Zed\Paypal\Business\Express\Mapper\PaypalExpressAddressMapper;
use MihaiStana\Zed\Paypal\PaypalConfig;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Express
 * @group ExpressOrderApproverTest
 */
class ExpressOrderApproverTest extends Unit
{
    protected const string PAYPAL_ORDER_ID = 'ORDER-EXPRESS-1';

    protected PaypalApiInterface&MockObject $paypalApiMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paypalApiMock = $this->createMock(PaypalApiInterface::class);
    }

    public function testApproveExpandsQuoteForGuestCheckout(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder());

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createApprover()->approveExpressOrder($this->createRequest($this->createQuote()));

        // Assert
        $this->assertTrue($paypalExpressApprovalResponseTransfer->getIsSuccessful());
        $quoteTransfer = $paypalExpressApprovalResponseTransfer->getQuoteOrFail();
        $customerTransfer = $quoteTransfer->getCustomerOrFail();
        $this->assertTrue($customerTransfer->getIsGuest());
        $this->assertSame('buyer@example.com', $customerTransfer->getEmail());
        $this->assertSame('Jane', $customerTransfer->getFirstName());
        $this->assertSame('Doe', $customerTransfer->getLastName());

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            $this->assertSame('Unter den Linden', $itemTransfer->getShipmentOrFail()->getShippingAddressOrFail()->getAddress1());
        }

        $this->assertSame('1', $quoteTransfer->getBillingAddressOrFail()->getAddress2());
        $this->assertTrue($quoteTransfer->getBillingSameAsShipping());

        $paymentTransfer = $quoteTransfer->getPaymentOrFail();
        $this->assertSame('paypal', $paymentTransfer->getPaymentSelection());
        $this->assertSame('Paypal', $paymentTransfer->getPaymentProvider());
        $this->assertSame(static::PAYPAL_ORDER_ID, $paymentTransfer->getPaypalOrFail()->getPaypalOrderId());
        $this->assertNull($paymentTransfer->getPaypalOrFail()->getExpressOrderId());
    }

    public function testApproveKeepsLoggedInCustomer(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder());
        $quoteTransfer = $this->createQuote()->setCustomer(
            (new CustomerTransfer())->setCustomerReference('DE--CUST-1')->setEmail('customer@example.com')->setIsGuest(false),
        );

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createApprover()->approveExpressOrder($this->createRequest($quoteTransfer));

        // Assert
        $this->assertTrue($paypalExpressApprovalResponseTransfer->getIsSuccessful());
        $this->assertSame('customer@example.com', $paypalExpressApprovalResponseTransfer->getQuoteOrFail()->getCustomerOrFail()->getEmail());
    }

    public function testApproveRejectsOrderOfAnotherCart(): void
    {
        // Arrange
        $this->paypalApiMock->expects($this->never())->method('getOrder');

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createApprover()->approveExpressOrder(
            $this->createRequest($this->createQuote())->setPaypalOrderId('ORDER-OF-SOMEONE-ELSE'),
        );

        // Assert
        $this->assertFalse($paypalExpressApprovalResponseTransfer->getIsSuccessful());
        $this->assertSame(ExpressOrderApprover::ERROR_NAME_ORDER_MISMATCH, $paypalExpressApprovalResponseTransfer->getErrorOrFail()->getName());
        $this->assertNull($paypalExpressApprovalResponseTransfer->getQuoteOrFail()->getPaymentOrFail()->getPaypalOrFail()->getPaypalOrderId());
    }

    public function testApproveAcceptsOrderOfHeadlessCartByUuid(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder()->setCustomId('CART-1'));
        $quoteTransfer = $this->createQuote()->setUuid('CART-1')->setPayment(null);

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createApprover()->approveExpressOrder($this->createRequest($quoteTransfer));

        // Assert
        $this->assertTrue($paypalExpressApprovalResponseTransfer->getIsSuccessful());
        $this->assertSame(static::PAYPAL_ORDER_ID, $paypalExpressApprovalResponseTransfer->getQuoteOrFail()->getPaymentOrFail()->getPaypalOrFail()->getPaypalOrderId());
    }

    public function testApproveRejectsOrderCreatedForAnotherHeadlessCart(): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($this->createApprovedOrder()->setCustomId('OTHER-CART'));
        $quoteTransfer = $this->createQuote()->setUuid('CART-1')->setPayment(null);

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createApprover()->approveExpressOrder($this->createRequest($quoteTransfer));

        // Assert
        $this->assertFalse($paypalExpressApprovalResponseTransfer->getIsSuccessful());
        $this->assertSame(ExpressOrderApprover::ERROR_NAME_ORDER_MISMATCH, $paypalExpressApprovalResponseTransfer->getErrorOrFail()->getName());
    }

    /**
     * @dataProvider invalidOrderDataProvider
     */
    public function testApproveRejectsInvalidOrders(PaypalOrderResponseTransfer $paypalOrderResponseTransfer, string $expectedErrorName): void
    {
        // Arrange
        $this->paypalApiMock->method('getOrder')->willReturn($paypalOrderResponseTransfer);

        // Act
        $paypalExpressApprovalResponseTransfer = $this->createApprover()->approveExpressOrder($this->createRequest($this->createQuote()));

        // Assert
        $this->assertFalse($paypalExpressApprovalResponseTransfer->getIsSuccessful());
        $this->assertSame($expectedErrorName, $paypalExpressApprovalResponseTransfer->getErrorOrFail()->getName());
    }

    /**
     * @return array<string, array{\Generated\Shared\Transfer\PaypalOrderResponseTransfer, string}>
     */
    public function invalidOrderDataProvider(): array
    {
        return [
            'not approved' => [$this->createApprovedOrder()->setStatus('PAYER_ACTION_REQUIRED'), ExpressOrderApprover::ERROR_NAME_ORDER_NOT_APPROVED],
            'other currency' => [$this->createApprovedOrder()->setCurrencyCode('USD'), ExpressOrderApprover::ERROR_NAME_CURRENCY_MISMATCH],
            'no shipping address' => [$this->createApprovedOrder()->setShippingAddress(null), ExpressOrderApprover::ERROR_NAME_SHIPPING_ADDRESS_MISSING],
        ];
    }

    protected function createApprover(): ExpressOrderApprover
    {
        $paypalConfig = new PaypalConfig();

        return new ExpressOrderApprover(
            $this->paypalApiMock,
            new ExpressQuoteExpander(new PaypalExpressAddressMapper($paypalConfig), $paypalConfig),
        );
    }

    protected function createRequest(QuoteTransfer $quoteTransfer): PaypalExpressApprovalRequestTransfer
    {
        return (new PaypalExpressApprovalRequestTransfer())
            ->setQuote($quoteTransfer)
            ->setPaypalOrderId(static::PAYPAL_ORDER_ID);
    }

    protected function createQuote(): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->setCurrency((new CurrencyTransfer())->setCode('EUR'))
            ->setItems(new ArrayObject([(new ItemTransfer())->setSku('SKU-1'), (new ItemTransfer())->setSku('SKU-2')]))
            ->setPayment((new PaymentTransfer())->setPaypal((new PaypalPaymentTransfer())->setExpressOrderId(static::PAYPAL_ORDER_ID)));
    }

    protected function createApprovedOrder(): PaypalOrderResponseTransfer
    {
        return (new PaypalOrderResponseTransfer())
            ->setIsSuccessful(true)
            ->setPaypalOrderId(static::PAYPAL_ORDER_ID)
            ->setStatus('APPROVED')
            ->setCurrencyCode('EUR')
            ->setPayerEmail('buyer@example.com')
            ->setPayerGivenName('Jane')
            ->setPayerSurname('Doe')
            ->setShippingFullName('Jane Doe')
            ->setShippingAddress(
                (new PaypalAddressTransfer())->setAddressLine1('Unter den Linden 1')->setPostalCode('10117')->setCity('Berlin')->setCountryCode('DE'),
            );
    }
}
