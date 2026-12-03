<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderCreatorInterface;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderRequestBuilder;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;

class ExpressOrderCreator implements ExpressOrderCreatorInterface
{
    public const string ERROR_NAME_EMPTY_CART = 'EMPTY_CART';

    public function __construct(
        protected PaypalOrderCreatorInterface $paypalOrderCreator,
        protected PaypalConfig $paypalConfig,
        protected LocaleFacadeInterface $localeFacade,
    ) {
    }

    public function createExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer
    {
        if ($quoteTransfer->getItems()->count() === 0 || $quoteTransfer->getTotals() === null || $quoteTransfer->getCurrency() === null) {
            return (new PaypalOrderResponseTransfer())
                ->setIsSuccessful(false)
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_EMPTY_CART));
        }

        $quotePaypalPaymentTransfer = $quoteTransfer->getPayment()?->getPaypal();

        // The popup does not use the return URL, but PayPal sends the buyer there after confirming a changed amount.
        return $this->paypalOrderCreator->createOrder(
            (new PaypalCreateOrderRequestTransfer())
                ->setQuote($quoteTransfer)
                ->setReturnUrl($quotePaypalPaymentTransfer?->getReturnUrl() ?? $this->paypalConfig->getDefaultReturnUrl())
                ->setCancelUrl($quotePaypalPaymentTransfer?->getCancelUrl() ?? $this->paypalConfig->getDefaultCancelUrl())
                ->setLocale($quotePaypalPaymentTransfer?->getLocale() ?? $this->localeFacade->getCurrentLocaleName())
                ->setShippingPreference(PaypalOrderRequestBuilder::SHIPPING_PREFERENCE_GET_FROM_FILE)
                ->setUserAction(PaypalOrderRequestBuilder::USER_ACTION_CONTINUE),
        );
    }
}
