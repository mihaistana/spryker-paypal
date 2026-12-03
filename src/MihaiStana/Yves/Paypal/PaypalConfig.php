<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal;

use MihaiStana\Shared\Paypal\PaypalConfig as SharedPaypalConfig;
use MihaiStana\Shared\Paypal\PaypalConstants;
use Spryker\Yves\Kernel\AbstractBundleConfig;

/**
 * @method \MihaiStana\Shared\Paypal\PaypalConfig getSharedConfig()
 */
class PaypalConfig extends AbstractBundleConfig
{
    protected const string ROUTE_NAME_CHECKOUT_SUCCESS = 'checkout-success';

    protected const string ROUTE_NAME_CART = 'cart';

    protected const string ROUTE_NAME_HOME = 'home';

    protected const string ROUTE_NAME_CHECKOUT_SHIPMENT = 'checkout-shipment';

    protected const string GLOSSARY_KEY_EXPRESS_FAILED = 'paypal.express.error.approval';

    protected const string JS_SDK_URL = 'https://www.paypal.com/sdk/js';

    protected const string GLOSSARY_KEY_PAYMENT_FAILED = 'paypal.checkout.error.payment-failed';

    protected const string GLOSSARY_KEY_PAYMENT_DECLINED = 'paypal.checkout.error.payment-declined';

    protected const string GLOSSARY_KEY_PAYMENT_CANCELLED = 'paypal.checkout.payment-cancelled';

    protected const string GLOSSARY_KEY_PAYMENT_RECEIVED = 'paypal.checkout.payment-received';

    /**
     * @api
     */
    public function getCheckoutSuccessRouteName(): string
    {
        return static::ROUTE_NAME_CHECKOUT_SUCCESS;
    }

    /**
     * @api
     */
    public function getCartRouteName(): string
    {
        return static::ROUTE_NAME_CART;
    }

    /**
     * Specification:
     * - Route used after a successful payment that does not belong to the current session's quote,
     *   e.g. a guest whose session expired while paying.
     *
     * @api
     */
    public function getHomeRouteName(): string
    {
        return static::ROUTE_NAME_HOME;
    }

    /**
     * @api
     */
    public function getPaymentFailedMessage(): string
    {
        return static::GLOSSARY_KEY_PAYMENT_FAILED;
    }

    /**
     * @api
     */
    public function getPaymentDeclinedMessage(): string
    {
        return static::GLOSSARY_KEY_PAYMENT_DECLINED;
    }

    /**
     * @api
     */
    public function getPaymentCancelledMessage(): string
    {
        return static::GLOSSARY_KEY_PAYMENT_CANCELLED;
    }

    /**
     * @api
     */
    public function getPaymentReceivedMessage(): string
    {
        return static::GLOSSARY_KEY_PAYMENT_RECEIVED;
    }

    /**
     * Specification:
     * - Checkout step the buyer continues with after approving PayPal Express; customer, address and payment are set.
     *
     * @api
     */
    public function getCheckoutShipmentRouteName(): string
    {
        return static::ROUTE_NAME_CHECKOUT_SHIPMENT;
    }

    /**
     * @api
     */
    public function getExpressFailedMessage(): string
    {
        return static::GLOSSARY_KEY_EXPRESS_FAILED;
    }

    /**
     * Specification:
     * - Shows the PayPal Express buttons. Configured with `PaypalConstants::EXPRESS_CHECKOUT_ENABLED`, default `true`.
     *
     * @api
     */
    public function isExpressCheckoutEnabled(): bool
    {
        return (bool)$this->get(PaypalConstants::EXPRESS_CHECKOUT_ENABLED, true);
    }

    /**
     * Specification:
     * - Offers Pay Later in the Express buttons and shows `PaypalPayLaterMessageWidget`.
     * - Configured with `PaypalConstants::PAY_LATER_ENABLED`, default `true`.
     *
     * @api
     */
    public function isPayLaterEnabled(): bool
    {
        return (bool)$this->get(PaypalConstants::PAY_LATER_ENABLED, true);
    }

    /**
     * Specification:
     * - Client id for the PayPal JS SDK. It is public by design; the secret is only read in Zed.
     *
     * @api
     */
    public function getJsSdkClientId(): string
    {
        return trim((string)$this->get(PaypalConstants::CLIENT_ID, ''));
    }

    /**
     * Specification:
     * - Intent passed to the JS SDK; must match the intent the orders are created with in Zed.
     *
     * @api
     */
    public function getJsSdkIntent(): string
    {
        return strtolower((string)$this->get(PaypalConstants::PAYMENT_INTENT, SharedPaypalConfig::PAYMENT_INTENT_CAPTURE));
    }

    /**
     * @api
     */
    public function getJsSdkUrl(): string
    {
        return static::JS_SDK_URL;
    }
}
