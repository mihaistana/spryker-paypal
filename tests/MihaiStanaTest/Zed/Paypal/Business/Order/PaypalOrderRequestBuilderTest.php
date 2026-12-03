<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Order;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\CurrencyTransfer;
use Generated\Shared\Transfer\ExpenseTransfer;
use Generated\Shared\Transfer\ItemTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\ShipmentTransfer;
use Generated\Shared\Transfer\TotalsTransfer;
use MihaiStana\Zed\Paypal\Business\Order\Mapper\PaypalAddressMapper;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderRequestBuilder;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Order
 * @group PaypalOrderRequestBuilderTest
 */
class PaypalOrderRequestBuilderTest extends Unit
{
    protected const string PRICE_MODE_GROSS = 'GROSS_MODE';

    protected const string PRICE_MODE_NET = 'NET_MODE';

    protected const string SHIPMENT_EXPENSE_TYPE = 'SHIPMENT_EXPENSE_TYPE';

    protected PaypalOrderRequestBuilder $paypalOrderRequestBuilder;

    protected function setUp(): void
    {
        parent::setUp();

        $paypalConfig = new PaypalConfig();
        $this->paypalOrderRequestBuilder = new PaypalOrderRequestBuilder(new PaypalAddressMapper($paypalConfig), $paypalConfig);
    }

    public function testBuildInGrossModeSendsItemsAndShippingWithoutTax(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 2590, [
            $this->createItem('SKU-1', 2, 1000, 160),
        ], [
            $this->createExpense(static::SHIPMENT_EXPENSE_TYPE, 590, 94),
        ]);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertSame(2000, $paypalOrderRequestTransfer->getItemTotal());
        $this->assertSame(0, $paypalOrderRequestTransfer->getTaxTotal());
        $this->assertSame(590, $paypalOrderRequestTransfer->getShippingAmount());
        $this->assertSame(0, $paypalOrderRequestTransfer->getDiscountAmount());
        $this->assertSame(0, $paypalOrderRequestTransfer->getItems()[0]->getUnitTax());
        $this->assertBreakdownAddsUp($paypalOrderRequestTransfer);
    }

    public function testBuildSendsDiscountsAndRoundingDifferencesAsDiscount(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 2333, [
            $this->createItem('SKU-1', 3, 999, 0),
        ], [
            $this->createExpense(static::SHIPMENT_EXPENSE_TYPE, 0, 0),
        ]);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertSame(2997, $paypalOrderRequestTransfer->getItemTotal());
        $this->assertSame(664, $paypalOrderRequestTransfer->getDiscountAmount());
        $this->assertBreakdownAddsUp($paypalOrderRequestTransfer);
    }

    public function testBuildSendsPositiveDifferencesAsHandling(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 1250, [
            $this->createItem('SKU-1', 1, 1000, 0),
        ], [
            $this->createExpense('PAYMENT_FEE', 200, 0),
        ]);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertSame(250, $paypalOrderRequestTransfer->getHandlingAmount());
        $this->assertSame(0, $paypalOrderRequestTransfer->getShippingAmount());
        $this->assertBreakdownAddsUp($paypalOrderRequestTransfer);
    }

    public function testBuildInNetModeSendsItemTaxAndExpenseTaxInsideShipping(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_NET, 2975, [
            $this->createItem('SKU-1', 2, 1000, 190),
        ], [
            $this->createExpense(static::SHIPMENT_EXPENSE_TYPE, 500, 95),
        ]);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertSame(2000, $paypalOrderRequestTransfer->getItemTotal());
        $this->assertSame(380, $paypalOrderRequestTransfer->getTaxTotal());
        $this->assertSame(595, $paypalOrderRequestTransfer->getShippingAmount());
        $this->assertSame(190, $paypalOrderRequestTransfer->getItems()[0]->getUnitTax());
        $this->assertSame(0, $paypalOrderRequestTransfer->getHandlingAmount());
        $this->assertSame(0, $paypalOrderRequestTransfer->getDiscountAmount());
        $this->assertBreakdownAddsUp($paypalOrderRequestTransfer);
    }

    public function testBuildSendsTotalOnlyWhenDiscountExceedsItemTotal(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 100, [
            $this->createItem('SKU-1', 1, 500, 0),
        ], [
            $this->createExpense(static::SHIPMENT_EXPENSE_TYPE, 1000, 0),
        ]);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertCount(0, $paypalOrderRequestTransfer->getItems());
        $this->assertSame(100, $paypalOrderRequestTransfer->getTotalAmount());
    }

    public function testBuildUsesSingleShippingAddress(): void
    {
        // Arrange
        $addressTransfer = $this->createAddress('Main St', '12', 'Berlin', 'de');
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 2000, [
            $this->createItem('SKU-1', 1, 1000, 0, $addressTransfer),
            $this->createItem('SKU-2', 1, 1000, 0, clone $addressTransfer),
        ], []);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertSame(PaypalOrderRequestBuilder::SHIPPING_PREFERENCE_SET_PROVIDED_ADDRESS, $paypalOrderRequestTransfer->getShippingPreference());
        $this->assertSame('Jane Doe', $paypalOrderRequestTransfer->getShippingFullName());
        $this->assertSame('Main St 12', $paypalOrderRequestTransfer->getShippingAddressOrFail()->getAddressLine1());
        $this->assertSame('DE', $paypalOrderRequestTransfer->getShippingAddressOrFail()->getCountryCode());
    }

    public function testBuildDisablesShippingForMultipleAddresses(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 2000, [
            $this->createItem('SKU-1', 1, 1000, 0, $this->createAddress('Main St', '12', 'Berlin', 'DE')),
            $this->createItem('SKU-2', 1, 1000, 0, $this->createAddress('Other St', '3', 'Hamburg', 'DE')),
        ], []);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertSame(PaypalOrderRequestBuilder::SHIPPING_PREFERENCE_NO_SHIPPING, $paypalOrderRequestTransfer->getShippingPreference());
        $this->assertNull($paypalOrderRequestTransfer->getShippingAddress());
    }

    public function testBuildLetsPaypalCollectAddressWhenQuoteHasNone(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 1000, [$this->createItem('SKU-1', 1, 1000, 0)], []);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($this->createRequest($quoteTransfer));

        // Assert
        $this->assertSame(PaypalOrderRequestBuilder::SHIPPING_PREFERENCE_GET_FROM_FILE, $paypalOrderRequestTransfer->getShippingPreference());
    }

    public function testBuildBindsExpressOrderToCartWithoutReference(): void
    {
        // Arrange
        $address = $this->createAddress('Main St', '1', 'Berlin', 'DE');
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 1000, [$this->createItem('SKU-1', 1, 1000, 0, $address)], [])->setUuid('CART-1');
        $paypalCreateOrderRequestTransfer = $this->createRequest($quoteTransfer)
            ->setOrderReference(null)
            ->setShippingPreference(PaypalOrderRequestBuilder::SHIPPING_PREFERENCE_GET_FROM_FILE);

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build($paypalCreateOrderRequestTransfer);

        // Assert
        $this->assertSame('CART-1', $paypalOrderRequestTransfer->getCustomId());
        $this->assertNull($paypalOrderRequestTransfer->getInvoiceId());
        $this->assertNull($paypalOrderRequestTransfer->getShippingAddress());
        $this->assertSame(PaypalOrderRequestBuilder::SHIPPING_PREFERENCE_GET_FROM_FILE, $paypalOrderRequestTransfer->getShippingPreference());
    }

    public function testBuildMapsReferencesLocaleAndCurrency(): void
    {
        // Arrange
        $quoteTransfer = $this->createQuote(static::PRICE_MODE_GROSS, 1000, [$this->createItem('SKU-1', 1, 1000, 0)], []);
        $quoteTransfer->getCurrencyOrFail()->setCode('CHF');

        // Act
        $paypalOrderRequestTransfer = $this->paypalOrderRequestBuilder->build(
            $this->createRequest($quoteTransfer)->setLocale('de_CH')->setIntent('AUTHORIZE'),
        );

        // Assert
        $this->assertSame('DE--42', $paypalOrderRequestTransfer->getReferenceId());
        $this->assertSame('DE--42', $paypalOrderRequestTransfer->getInvoiceId());
        $this->assertSame('de-CH', $paypalOrderRequestTransfer->getLocale());
        $this->assertSame('CHF', $paypalOrderRequestTransfer->getCurrencyCode());
        $this->assertSame('AUTHORIZE', $paypalOrderRequestTransfer->getIntent());
        $this->assertSame(PaypalOrderRequestBuilder::USER_ACTION_PAY_NOW, $paypalOrderRequestTransfer->getUserAction());
    }

    protected function assertBreakdownAddsUp(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): void
    {
        $itemTotal = 0;
        $itemTax = 0;

        foreach ($paypalOrderRequestTransfer->getItems() as $paypalOrderItemTransfer) {
            $itemTotal += $paypalOrderItemTransfer->getUnitAmountOrFail() * $paypalOrderItemTransfer->getQuantityOrFail();
            $itemTax += (int)$paypalOrderItemTransfer->getUnitTax() * $paypalOrderItemTransfer->getQuantityOrFail();
        }

        $this->assertSame($itemTotal, $paypalOrderRequestTransfer->getItemTotal(), 'item_total must equal the sum of the items');
        $this->assertSame($itemTax, $paypalOrderRequestTransfer->getTaxTotal(), 'tax_total must equal the sum of the item taxes');
        $this->assertSame(
            $paypalOrderRequestTransfer->getTotalAmount(),
            $paypalOrderRequestTransfer->getItemTotal()
                + $paypalOrderRequestTransfer->getTaxTotal()
                + $paypalOrderRequestTransfer->getShippingAmount()
                + $paypalOrderRequestTransfer->getHandlingAmount()
                - $paypalOrderRequestTransfer->getDiscountAmount(),
            'the breakdown must add up to the total amount',
        );
    }

    /**
     * @param list<\Generated\Shared\Transfer\ItemTransfer> $itemTransfers
     * @param list<\Generated\Shared\Transfer\ExpenseTransfer> $expenseTransfers
     */
    protected function createQuote(string $priceMode, int $priceToPay, array $itemTransfers, array $expenseTransfers): QuoteTransfer
    {
        return (new QuoteTransfer())
            ->setPriceMode($priceMode)
            ->setCurrency((new CurrencyTransfer())->setCode('EUR')->setFractionDigits(2))
            ->setTotals((new TotalsTransfer())->setPriceToPay($priceToPay)->setGrandTotal($priceToPay))
            ->setItems(new ArrayObject($itemTransfers))
            ->setExpenses(new ArrayObject($expenseTransfers));
    }

    protected function createItem(string $sku, int $quantity, int $unitSubtotal, int $unitTax, ?AddressTransfer $shippingAddress = null): ItemTransfer
    {
        $itemTransfer = (new ItemTransfer())
            ->setSku($sku)
            ->setName(sprintf('Product %s', $sku))
            ->setQuantity($quantity)
            ->setUnitSubtotalAggregation($unitSubtotal)
            ->setUnitTaxAmountFullAggregation($unitTax);

        if ($shippingAddress !== null) {
            $itemTransfer->setShipment((new ShipmentTransfer())->setShippingAddress($shippingAddress));
        }

        return $itemTransfer;
    }

    protected function createExpense(string $type, int $sumPrice, int $sumTax): ExpenseTransfer
    {
        return (new ExpenseTransfer())->setType($type)->setSumPrice($sumPrice)->setSumTaxAmount($sumTax);
    }

    protected function createAddress(string $street, string $houseNumber, string $city, string $iso2Code): AddressTransfer
    {
        return (new AddressTransfer())
            ->setFirstName('Jane')
            ->setLastName('Doe')
            ->setAddress1($street)
            ->setAddress2($houseNumber)
            ->setZipCode('10115')
            ->setCity($city)
            ->setIso2Code($iso2Code);
    }

    protected function createRequest(QuoteTransfer $quoteTransfer): PaypalCreateOrderRequestTransfer
    {
        return (new PaypalCreateOrderRequestTransfer())
            ->setQuote($quoteTransfer)
            ->setOrderReference('DE--42')
            ->setReturnUrl('https://shop.local/paypal/return')
            ->setCancelUrl('https://shop.local/paypal/cancel');
    }
}
