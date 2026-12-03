<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal;

use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Yves\Paypal\Express\ExpressCheckoutProcessor;
use MihaiStana\Yves\Paypal\Express\ExpressCheckoutProcessorInterface;
use MihaiStana\Yves\Paypal\Form\DataProvider\PaypalSubFormDataProvider;
use MihaiStana\Yves\Paypal\Form\PaypalSubForm;
use MihaiStana\Yves\Paypal\Handler\PaypalPaymentHandler;
use MihaiStana\Yves\Paypal\Handler\PaypalPaymentHandlerInterface;
use MihaiStana\Yves\Paypal\JsSdk\JsSdkAmountFormatter;
use MihaiStana\Yves\Paypal\JsSdk\JsSdkAmountFormatterInterface;
use MihaiStana\Yves\Paypal\JsSdk\JsSdkUrlBuilder;
use MihaiStana\Yves\Paypal\JsSdk\JsSdkUrlBuilderInterface;
use MihaiStana\Yves\Paypal\Quote\CheckoutQuoteUpdater;
use MihaiStana\Yves\Paypal\Quote\CheckoutQuoteUpdaterInterface;
use Spryker\Client\Currency\CurrencyClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;
use Spryker\Client\Quote\QuoteClientInterface;
use Spryker\Yves\Kernel\AbstractFactory;
use Spryker\Yves\StepEngine\Dependency\Form\StepEngineFormDataProviderInterface;
use Spryker\Yves\StepEngine\Dependency\Form\SubFormInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @method \MihaiStana\Client\Paypal\PaypalClientInterface getClient()
 * @method \MihaiStana\Yves\Paypal\PaypalConfig getConfig()
 */
class PaypalFactory extends AbstractFactory
{
    public function createPaypalSubForm(): SubFormInterface
    {
        return new PaypalSubForm();
    }

    public function createPaypalSubFormDataProvider(): StepEngineFormDataProviderInterface
    {
        return new PaypalSubFormDataProvider();
    }

    public function createPaypalPaymentHandler(): PaypalPaymentHandlerInterface
    {
        return new PaypalPaymentHandler(
            $this->getRouter(),
            $this->getLocaleClient(),
        );
    }

    public function createCheckoutQuoteUpdater(): CheckoutQuoteUpdaterInterface
    {
        return new CheckoutQuoteUpdater($this->getQuoteClient());
    }

    public function createExpressCheckoutProcessor(): ExpressCheckoutProcessorInterface
    {
        return new ExpressCheckoutProcessor(
            $this->getPaypalClient(),
            $this->getQuoteClient(),
            $this->createPaypalPaymentHandler(),
        );
    }

    public function createJsSdkUrlBuilder(): JsSdkUrlBuilderInterface
    {
        return new JsSdkUrlBuilder(
            $this->getConfig(),
            $this->getCurrencyClient(),
            $this->getLocaleClient(),
        );
    }

    public function createJsSdkAmountFormatter(): JsSdkAmountFormatterInterface
    {
        return new JsSdkAmountFormatter($this->getCurrencyClient());
    }

    public function getCurrencyClient(): CurrencyClientInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::CLIENT_CURRENCY);
    }

    public function getPaypalClient(): PaypalClientInterface
    {
        return $this->getClient();
    }

    public function getRouter(): UrlGeneratorInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::SERVICE_ROUTER);
    }

    public function getLocaleClient(): LocaleClientInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::CLIENT_LOCALE);
    }

    public function getQuoteClient(): QuoteClientInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::CLIENT_QUOTE);
    }
}
