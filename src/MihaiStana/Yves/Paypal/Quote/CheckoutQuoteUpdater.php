<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Quote;

use ArrayObject;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig;
use Spryker\Client\Quote\QuoteClientInterface;

class CheckoutQuoteUpdater implements CheckoutQuoteUpdaterInterface
{
    public function __construct(protected QuoteClientInterface $quoteClient)
    {
    }

    public function prepareForSuccessStep(?string $orderReference): bool
    {
        $quoteTransfer = $this->quoteClient->getQuote();

        if ($orderReference === null || $quoteTransfer->getOrderReference() !== $orderReference) {
            return false;
        }

        if ($quoteTransfer->getErrors()->count() > 0) {
            $this->quoteClient->setQuote($quoteTransfer->setErrors(new ArrayObject()));
        }

        return true;
    }

    public function detachPlacedOrder(?string $orderReference = null): void
    {
        $quoteTransfer = $this->quoteClient->getQuote();

        if (!$this->isPlacedPaypalOrder($quoteTransfer, $orderReference)) {
            return;
        }

        $quoteTransfer
            ->setOrderReference(null)
            ->setIsOrderPlacedSuccessfully(null)
            ->setErrors(new ArrayObject());

        $this->quoteClient->setQuote($quoteTransfer);
    }

    protected function isPlacedPaypalOrder(QuoteTransfer $quoteTransfer, ?string $orderReference): bool
    {
        if ($quoteTransfer->getOrderReference() === null) {
            return false;
        }

        if ($quoteTransfer->getPayment()?->getPaymentSelection() !== PaypalConfig::PAYMENT_METHOD_PAYPAL) {
            return false;
        }

        return $orderReference === null || $orderReference === $quoteTransfer->getOrderReference();
    }
}
