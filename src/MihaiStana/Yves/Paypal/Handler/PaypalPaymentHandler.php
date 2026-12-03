<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Handler;

use Generated\Shared\Transfer\PaymentTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig;
use MihaiStana\Yves\Paypal\Plugin\Router\PaypalRouteProviderPlugin;
use Spryker\Client\Locale\LocaleClientInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PaypalPaymentHandler implements PaypalPaymentHandlerInterface
{
    public function __construct(
        protected UrlGeneratorInterface $urlGenerator,
        protected LocaleClientInterface $localeClient,
    ) {
    }

    public function addPaymentToQuote(QuoteTransfer $quoteTransfer): QuoteTransfer
    {
        $quoteTransfer = $this->addReturnUrlsToQuote($quoteTransfer);

        $quoteTransfer->getPaymentOrFail()
            ->setPaymentProvider(PaypalConfig::PAYMENT_PROVIDER_NAME)
            ->setPaymentMethod(PaypalConfig::PAYMENT_METHOD_PAYPAL)
            ->setPaymentSelection(PaypalConfig::PAYMENT_METHOD_PAYPAL);

        return $quoteTransfer;
    }

    public function addReturnUrlsToQuote(QuoteTransfer $quoteTransfer): QuoteTransfer
    {
        $paymentTransfer = $quoteTransfer->getPayment() ?? new PaymentTransfer();
        $paypalPaymentTransfer = $paymentTransfer->getPaypal() ?? new PaypalPaymentTransfer();

        $paypalPaymentTransfer
            ->setReturnUrl($this->urlGenerator->generate(PaypalRouteProviderPlugin::ROUTE_NAME_RETURN, [], UrlGeneratorInterface::ABSOLUTE_URL))
            ->setCancelUrl($this->urlGenerator->generate(PaypalRouteProviderPlugin::ROUTE_NAME_CANCEL, [], UrlGeneratorInterface::ABSOLUTE_URL))
            ->setLocale($this->localeClient->getCurrentLocale());

        return $quoteTransfer->setPayment($paymentTransfer->setPaypal($paypalPaymentTransfer));
    }
}
