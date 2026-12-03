<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\ShipmentTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig as SharedPaypalConfig;
use MihaiStana\Zed\Paypal\Business\Express\Mapper\PaypalExpressAddressMapperInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;

class ExpressQuoteExpander implements ExpressQuoteExpanderInterface
{
    public function __construct(
        protected PaypalExpressAddressMapperInterface $paypalExpressAddressMapper,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function expandWithApprovedOrder(QuoteTransfer $quoteTransfer, PaypalOrderResponseTransfer $paypalOrderResponseTransfer): QuoteTransfer
    {
        $addressTransfer = $this->paypalExpressAddressMapper->mapPaypalOrderResponseTransferToAddressTransfer(
            $paypalOrderResponseTransfer,
            new AddressTransfer(),
        );

        $quoteTransfer = $this->expandWithCustomer($quoteTransfer, $paypalOrderResponseTransfer, $addressTransfer);
        $quoteTransfer = $this->expandWithAddresses($quoteTransfer, $addressTransfer);

        return $this->expandWithPayment($quoteTransfer, $paypalOrderResponseTransfer);
    }

    protected function expandWithCustomer(
        QuoteTransfer $quoteTransfer,
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
        AddressTransfer $addressTransfer,
    ): QuoteTransfer {
        $customerTransfer = $quoteTransfer->getCustomer();

        if ($customerTransfer !== null && $customerTransfer->getCustomerReference() !== null && !$customerTransfer->getIsGuest()) {
            return $quoteTransfer;
        }

        $firstName = $paypalOrderResponseTransfer->getPayerGivenName() ?? $addressTransfer->getFirstName();
        $lastName = $paypalOrderResponseTransfer->getPayerSurname() ?? $addressTransfer->getLastName();

        return $quoteTransfer->setCustomer(
            ($customerTransfer ?? new CustomerTransfer())
                ->setIsGuest(true)
                ->setEmail($paypalOrderResponseTransfer->getPayerEmail())
                ->setSalutation($this->paypalConfig->getExpressSalutation())
                ->setFirstName($firstName)
                ->setLastName($lastName),
        );
    }

    protected function expandWithAddresses(QuoteTransfer $quoteTransfer, AddressTransfer $addressTransfer): QuoteTransfer
    {
        foreach ($quoteTransfer->getItems() as $itemTransfer) {
            $itemTransfer->setShipment(
                ($itemTransfer->getShipment() ?? new ShipmentTransfer())->setShippingAddress(clone $addressTransfer),
            );
        }

        return $quoteTransfer
            ->setShippingAddress(clone $addressTransfer)
            ->setBillingAddress(clone $addressTransfer)
            ->setBillingSameAsShipping(true);
    }

    protected function expandWithPayment(QuoteTransfer $quoteTransfer, PaypalOrderResponseTransfer $paypalOrderResponseTransfer): QuoteTransfer
    {
        $paymentTransfer = $quoteTransfer->getPayment() ?? new PaymentTransfer();
        $paypalPaymentTransfer = ($paymentTransfer->getPaypal() ?? new PaypalPaymentTransfer())
            ->setPaypalOrderId($paypalOrderResponseTransfer->getPaypalOrderIdOrFail())
            ->setPayerId($paypalOrderResponseTransfer->getPayerId())
            ->setExpressOrderId(null);

        $paymentTransfer
            ->setPaymentProvider(SharedPaypalConfig::PAYMENT_PROVIDER_NAME)
            ->setPaymentMethod(SharedPaypalConfig::PAYMENT_METHOD_PAYPAL)
            ->setPaymentSelection(SharedPaypalConfig::PAYMENT_METHOD_PAYPAL)
            ->setPaypal($paypalPaymentTransfer);

        return $quoteTransfer->setPayment($paymentTransfer);
    }
}
