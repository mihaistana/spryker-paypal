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
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\TotalsTransfer;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderCreator;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderCreatorInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Express
 * @group ExpressOrderCreatorTest
 */
class ExpressOrderCreatorTest extends Unit
{
    public function testCreateExpressOrderLetsBuyerChooseAddressAndKeepsReturnUrls(): void
    {
        // Arrange
        $paypalOrderCreatorMock = $this->createMock(PaypalOrderCreatorInterface::class);
        $paypalOrderCreatorMock->expects($this->once())
            ->method('createOrder')
            ->with($this->callback(fn (PaypalCreateOrderRequestTransfer $request): bool => $request->getIdSalesOrder() === null
                && $request->getShippingPreference() === 'GET_FROM_FILE'
                && $request->getUserAction() === 'CONTINUE'
                && $request->getReturnUrl() === 'https://shop.local/paypal/return'
                && $request->getCancelUrl() === 'https://shop.local/paypal/cancel'
                && $request->getLocale() === 'de_DE'))
            ->willReturn((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setPaypalOrderId('ORDER-1'));

        // Act
        $paypalOrderResponseTransfer = $this->createCreator($paypalOrderCreatorMock)->createExpressOrder($this->createQuote());

        // Assert
        $this->assertSame('ORDER-1', $paypalOrderResponseTransfer->getPaypalOrderId());
    }

    public function testCreateExpressOrderRejectsEmptyCart(): void
    {
        // Arrange
        $paypalOrderCreatorMock = $this->createMock(PaypalOrderCreatorInterface::class);
        $paypalOrderCreatorMock->expects($this->never())->method('createOrder');

        // Act
        $paypalOrderResponseTransfer = $this->createCreator($paypalOrderCreatorMock)->createExpressOrder($this->createQuote()->setItems(new ArrayObject()));

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame(ExpressOrderCreator::ERROR_NAME_EMPTY_CART, $paypalOrderResponseTransfer->getErrorOrFail()->getName());
    }

    protected function createCreator(PaypalOrderCreatorInterface $paypalOrderCreator): ExpressOrderCreator
    {
        $localeFacadeMock = $this->createMock(LocaleFacadeInterface::class);
        $localeFacadeMock->method('getCurrentLocaleName')->willReturn('en_US');

        return new ExpressOrderCreator($paypalOrderCreator, new PaypalConfig(), $localeFacadeMock);
    }

    protected function createQuote(): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->setItems(new ArrayObject([(new ItemTransfer())->setSku('SKU-1')]))
            ->setTotals((new TotalsTransfer())->setGrandTotal(1000))
            ->setCurrency((new CurrencyTransfer())->setCode('EUR'))
            ->setPayment((new PaymentTransfer())->setPaypal(
                (new PaypalPaymentTransfer())
                    ->setReturnUrl('https://shop.local/paypal/return')
                    ->setCancelUrl('https://shop.local/paypal/cancel')
                    ->setLocale('de_DE'),
            ));
    }
}
