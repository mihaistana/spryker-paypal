<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Order;

use ArrayObject;
use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\PaypalAddressTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderItemTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Zed\Paypal\Business\Order\Mapper\PaypalAddressMapperInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;

class PaypalOrderRequestBuilder implements PaypalOrderRequestBuilderInterface
{
    public const string SHIPPING_PREFERENCE_SET_PROVIDED_ADDRESS = 'SET_PROVIDED_ADDRESS';

    public const string SHIPPING_PREFERENCE_GET_FROM_FILE = 'GET_FROM_FILE';

    public const string SHIPPING_PREFERENCE_NO_SHIPPING = 'NO_SHIPPING';

    public const string USER_ACTION_PAY_NOW = 'PAY_NOW';

    public const string USER_ACTION_CONTINUE = 'CONTINUE';

    public function __construct(
        protected PaypalAddressMapperInterface $paypalAddressMapper,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function build(PaypalCreateOrderRequestTransfer $paypalCreateOrderRequestTransfer): PaypalOrderRequestTransfer
    {
        $quoteTransfer = $paypalCreateOrderRequestTransfer->getQuoteOrFail();
        $currencyTransfer = $quoteTransfer->getCurrencyOrFail();
        $orderReference = $this->truncate($paypalCreateOrderRequestTransfer->getOrderReference(), $this->paypalConfig->getReferenceMaxLength());

        $paypalOrderRequestTransfer = (new PaypalOrderRequestTransfer())
            ->setIntent($paypalCreateOrderRequestTransfer->getIntent() ?? $this->paypalConfig->getPaymentIntent())
            ->setReferenceId($orderReference)
            ->setInvoiceId($orderReference)
            // Express orders have no order reference yet: the cart uuid binds the PayPal order to the cart.
            ->setCustomId($orderReference ?? $this->truncate($quoteTransfer->getUuid(), $this->paypalConfig->getReferenceMaxLength()))
            ->setCurrencyCode($currencyTransfer->getCodeOrFail())
            ->setFractionDigits($currencyTransfer->getFractionDigits())
            ->setTotalAmount($this->getTotalAmount($quoteTransfer))
            ->setBrandName($this->paypalConfig->getBrandName())
            ->setLocale($this->normalizeLocale($paypalCreateOrderRequestTransfer->getLocale()))
            ->setReturnUrl($paypalCreateOrderRequestTransfer->getReturnUrl())
            ->setCancelUrl($paypalCreateOrderRequestTransfer->getCancelUrl())
            ->setUserAction($paypalCreateOrderRequestTransfer->getUserAction() ?? static::USER_ACTION_PAY_NOW);

        $paypalOrderRequestTransfer = $this->addItemsAndBreakdown($quoteTransfer, $paypalOrderRequestTransfer);

        $shippingPreference = $paypalCreateOrderRequestTransfer->getShippingPreference();

        // Express orders are created from the cart: the buyer picks the address on PayPal.
        if ($shippingPreference !== null && $shippingPreference !== static::SHIPPING_PREFERENCE_SET_PROVIDED_ADDRESS) {
            return $paypalOrderRequestTransfer->setShippingPreference($shippingPreference);
        }

        return $this->addShipping($quoteTransfer, $paypalOrderRequestTransfer);
    }

    protected function getTotalAmount(QuoteTransfer $quoteTransfer): int
    {
        $totalsTransfer = $quoteTransfer->getTotalsOrFail();

        return $totalsTransfer->getPriceToPay() ?? $totalsTransfer->getGrandTotalOrFail();
    }

    protected function addItemsAndBreakdown(QuoteTransfer $quoteTransfer, PaypalOrderRequestTransfer $paypalOrderRequestTransfer): PaypalOrderRequestTransfer
    {
        if (!$this->paypalConfig->isItemDetailsEnabled()) {
            return $paypalOrderRequestTransfer;
        }

        $isNetMode = $quoteTransfer->getPriceMode() === $this->paypalConfig->getNetPriceMode();
        $paypalOrderItemTransfers = $this->buildItems($quoteTransfer, $isNetMode);

        if ($paypalOrderItemTransfers === null) {
            return $paypalOrderRequestTransfer;
        }

        $itemTotal = 0;
        $taxTotal = 0;

        foreach ($paypalOrderItemTransfers as $paypalOrderItemTransfer) {
            $itemTotal += $paypalOrderItemTransfer->getUnitAmountOrFail() * $paypalOrderItemTransfer->getQuantityOrFail();
            $taxTotal += (int)$paypalOrderItemTransfer->getUnitTax() * $paypalOrderItemTransfer->getQuantityOrFail();
        }

        [$shippingAmount, $handlingAmount] = $this->sumExpenses($quoteTransfer, $isNetMode);

        $difference = $paypalOrderRequestTransfer->getTotalAmountOrFail() - ($itemTotal + $taxTotal + $shippingAmount + $handlingAmount);
        $discountAmount = $difference < 0 ? -$difference : 0;
        $handlingAmount += $difference > 0 ? $difference : 0;

        if ($discountAmount > $itemTotal) {
            return $paypalOrderRequestTransfer;
        }

        return $paypalOrderRequestTransfer
            ->setItems(new ArrayObject($paypalOrderItemTransfers))
            ->setItemTotal($itemTotal)
            ->setTaxTotal($taxTotal)
            ->setShippingAmount($shippingAmount)
            ->setHandlingAmount($handlingAmount)
            ->setDiscountAmount($discountAmount);
    }

    /**
     * Returns null when an item cannot be represented in PayPal (no quantity, negative price);
     * the order is then sent with the total amount only.
     *
     * @return list<\Generated\Shared\Transfer\PaypalOrderItemTransfer>|null
     */
    protected function buildItems(QuoteTransfer $quoteTransfer, bool $isNetMode): ?array
    {
        $paypalOrderItemTransfers = [];

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            $quantity = (int)$itemTransfer->getQuantity();
            $unitAmount = (int)$itemTransfer->getUnitSubtotalAggregation();

            if ($quantity <= 0 || $unitAmount < 0) {
                return null;
            }

            $paypalOrderItemTransfers[] = (new PaypalOrderItemTransfer())
                ->setName($this->truncate($itemTransfer->getName() ?? $itemTransfer->getSku(), $this->paypalConfig->getItemNameMaxLength()))
                ->setSku($this->truncate($itemTransfer->getSku(), $this->paypalConfig->getItemSkuMaxLength()))
                ->setQuantity($quantity)
                ->setUnitAmount($unitAmount)
                ->setUnitTax($isNetMode ? (int)$itemTransfer->getUnitTaxAmountFullAggregation() : 0);
        }

        return $paypalOrderItemTransfers === [] ? null : $paypalOrderItemTransfers;
    }

    /**
     * PayPal requires `tax_total` to equal the sum of the item taxes, so in net mode the expense tax
     * is included in the shipping and handling amounts instead.
     *
     * @return array{int, int} Shipping amount and handling amount.
     */
    protected function sumExpenses(QuoteTransfer $quoteTransfer, bool $isNetMode): array
    {
        $shippingAmount = 0;
        $handlingAmount = 0;

        foreach ($quoteTransfer->getExpenses() as $expenseTransfer) {
            $amount = (int)$expenseTransfer->getSumPrice() + ($isNetMode ? (int)$expenseTransfer->getSumTaxAmount() : 0);

            if ($expenseTransfer->getType() === $this->paypalConfig->getShipmentExpenseType()) {
                $shippingAmount += $amount;

                continue;
            }

            $handlingAmount += $amount;
        }

        return [$shippingAmount, $handlingAmount];
    }

    protected function addShipping(QuoteTransfer $quoteTransfer, PaypalOrderRequestTransfer $paypalOrderRequestTransfer): PaypalOrderRequestTransfer
    {
        $addressTransfers = $this->collectShippingAddresses($quoteTransfer);

        if ($addressTransfers === []) {
            return $paypalOrderRequestTransfer->setShippingPreference(static::SHIPPING_PREFERENCE_GET_FROM_FILE);
        }

        if (count($addressTransfers) > 1) {
            return $paypalOrderRequestTransfer->setShippingPreference(static::SHIPPING_PREFERENCE_NO_SHIPPING);
        }

        $addressTransfer = reset($addressTransfers);

        return $paypalOrderRequestTransfer
            ->setShippingPreference(static::SHIPPING_PREFERENCE_SET_PROVIDED_ADDRESS)
            ->setShippingFullName($this->paypalAddressMapper->mapAddressTransferToFullName($addressTransfer))
            ->setShippingAddress(
                $this->paypalAddressMapper->mapAddressTransferToPaypalAddressTransfer($addressTransfer, new PaypalAddressTransfer()),
            );
    }

    /**
     * Distinct shipping addresses of the quote, keyed by their PayPal representation.
     * Addresses without a country cannot be sent to PayPal and are ignored.
     *
     * @return array<string, \Generated\Shared\Transfer\AddressTransfer>
     */
    protected function collectShippingAddresses(QuoteTransfer $quoteTransfer): array
    {
        $addressTransfers = [];

        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            $addressTransfers = $this->addAddress($addressTransfers, $itemTransfer->getShipment()?->getShippingAddress());
        }

        if ($addressTransfers !== []) {
            return $addressTransfers;
        }

        return $this->addAddress($addressTransfers, $quoteTransfer->getShippingAddress());
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\AddressTransfer> $addressTransfers
     *
     * @return array<string, \Generated\Shared\Transfer\AddressTransfer>
     */
    protected function addAddress(array $addressTransfers, ?AddressTransfer $addressTransfer): array
    {
        if ($addressTransfer === null || !$addressTransfer->getIso2Code()) {
            return $addressTransfers;
        }

        $paypalAddressTransfer = $this->paypalAddressMapper->mapAddressTransferToPaypalAddressTransfer($addressTransfer, new PaypalAddressTransfer());
        $key = implode('|', [
            $this->paypalAddressMapper->mapAddressTransferToFullName($addressTransfer),
            $paypalAddressTransfer->getAddressLine1(),
            $paypalAddressTransfer->getAddressLine2(),
            $paypalAddressTransfer->getPostalCode(),
            $paypalAddressTransfer->getCity(),
            $paypalAddressTransfer->getCountryCode(),
        ]);
        $addressTransfers[$key] = $addressTransfer;

        return $addressTransfers;
    }

    /**
     * Spryker locales use `de_DE`, PayPal expects BCP 47 `de-DE`.
     */
    protected function normalizeLocale(?string $locale): string
    {
        if ($locale === null || $locale === '') {
            return $this->paypalConfig->getDefaultLocale();
        }

        return str_replace('_', '-', $locale);
    }

    protected function truncate(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr($value, 0, $maxLength);
    }
}
