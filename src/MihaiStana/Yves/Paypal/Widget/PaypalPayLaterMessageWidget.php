<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Widget;

use Spryker\Yves\Kernel\Widget\AbstractWidget;

/**
 * PayPal Pay Later message ("Pay in 30 days", installments) for an amount in minor units. PayPal decides from the
 * merchant account, currency and amount which offer is shown, and shows nothing when none is available.
 *
 * Product page: `{% widget 'PaypalPayLaterMessageWidget' args [data.product.price, 'product'] only %}{% endwidget %}`
 * Cart page: `{% widget 'PaypalPayLaterMessageWidget' args [data.cart.totals.grandTotal, 'cart'] only %}{% endwidget %}`
 *
 * @method \MihaiStana\Yves\Paypal\PaypalFactory getFactory()
 * @method \MihaiStana\Yves\Paypal\PaypalConfig getConfig()
 */
class PaypalPayLaterMessageWidget extends AbstractWidget
{
    protected const string PARAMETER_IS_ENABLED = 'isEnabled';

    protected const string PARAMETER_SDK_URL = 'sdkUrl';

    protected const string PARAMETER_AMOUNT = 'amount';

    protected const string PARAMETER_PLACEMENT = 'placement';

    protected const string DEFAULT_PLACEMENT = 'product';

    public function __construct(?int $amount, string $placement = self::DEFAULT_PLACEMENT)
    {
        $sdkUrl = $this->getConfig()->isPayLaterEnabled() && (int)$amount > 0
            ? $this->getFactory()->createJsSdkUrlBuilder()->buildSdkUrl()
            : null;

        $this->addParameter(static::PARAMETER_IS_ENABLED, $sdkUrl !== null);
        $this->addParameter(static::PARAMETER_SDK_URL, $sdkUrl);
        $this->addParameter(static::PARAMETER_AMOUNT, $sdkUrl !== null ? $this->getFactory()->createJsSdkAmountFormatter()->format((int)$amount) : null);
        $this->addParameter(static::PARAMETER_PLACEMENT, $placement);
    }

    public static function getName(): string
    {
        return 'PaypalPayLaterMessageWidget';
    }

    public static function getTemplate(): string
    {
        return '@Paypal/views/paypal-pay-later-message/paypal-pay-later-message.twig';
    }
}
