<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Widget;

use Spryker\Yves\Kernel\Widget\AbstractWidget;

/**
 * PayPal Express buttons (PayPal JS SDK), including Pay Later when enabled. Place it on the cart page, e.g. next to
 * the checkout button: `{% widget 'PaypalExpressButtonWidget' only %}{% endwidget %}`.
 *
 * @method \MihaiStana\Yves\Paypal\PaypalFactory getFactory()
 * @method \MihaiStana\Yves\Paypal\PaypalConfig getConfig()
 */
class PaypalExpressButtonWidget extends AbstractWidget
{
    protected const string PARAMETER_IS_ENABLED = 'isEnabled';

    protected const string PARAMETER_SDK_URL = 'sdkUrl';

    public function __construct()
    {
        $sdkUrl = $this->isAvailable() ? $this->getFactory()->createJsSdkUrlBuilder()->buildSdkUrl() : null;

        $this->addParameter(static::PARAMETER_IS_ENABLED, $sdkUrl !== null);
        $this->addParameter(static::PARAMETER_SDK_URL, $sdkUrl);
    }

    public static function getName(): string
    {
        return 'PaypalExpressButtonWidget';
    }

    public static function getTemplate(): string
    {
        return '@Paypal/views/paypal-express-button/paypal-express-button.twig';
    }

    protected function isAvailable(): bool
    {
        return $this->getConfig()->isExpressCheckoutEnabled()
            && $this->getFactory()->getQuoteClient()->getQuote()->getItems()->count() > 0;
    }
}
