<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Shared\Paypal;

/**
 * Declares global environment configuration keys. Do not use it for other class constants.
 */
interface PaypalConstants
{
    /**
     * Specification:
     * - REST API client id of the PayPal app.
     *
     * @api
     */
    public const string CLIENT_ID = 'PAYPAL:CLIENT_ID';

    /**
     * Specification:
     * - REST API secret of the PayPal app. Server side only, never expose it to Yves or Glue.
     *
     * @api
     */
    public const string CLIENT_SECRET = 'PAYPAL:CLIENT_SECRET';

    /**
     * Specification:
     * - PayPal environment: `sandbox` or `live`.
     * - Selects the API base URL unless `API_BASE_URL` is set.
     *
     * @api
     */
    public const string ENVIRONMENT = 'PAYPAL:ENVIRONMENT';

    /**
     * Specification:
     * - Optional API base URL override, e.g. for a mock server in tests.
     *
     * @api
     */
    public const string API_BASE_URL = 'PAYPAL:API_BASE_URL';

    /**
     * Specification:
     * - Request timeout in seconds for PayPal API calls.
     *
     * @api
     */
    public const string API_TIMEOUT = 'PAYPAL:API_TIMEOUT';

    /**
     * Specification:
     * - Payment intent used when creating PayPal orders: `CAPTURE` or `AUTHORIZE`.
     *
     * @api
     */
    public const string PAYMENT_INTENT = 'PAYPAL:PAYMENT_INTENT';

    /**
     * Specification:
     * - Optional brand name shown on the PayPal pages. When empty PayPal uses the account name.
     *
     * @api
     */
    public const string BRAND_NAME = 'PAYPAL:BRAND_NAME';

    /**
     * Specification:
     * - Id of the webhook registered in the PayPal app (Developer Dashboard > Apps > Webhooks).
     * - Required to verify webhook signatures; webhooks are rejected while it is empty.
     *
     * @api
     */
    public const string WEBHOOK_ID = 'PAYPAL:WEBHOOK_ID';

    /**
     * Specification:
     * - Absolute URL PayPal sends the buyer to after approving, when the checkout did not provide one.
     * - Required for headless (Glue) checkouts; Yves generates its own `/paypal/return` URL.
     * - PayPal appends `token` (the PayPal order id) and `PayerID`.
     *
     * @api
     */
    public const string RETURN_URL = 'PAYPAL:RETURN_URL';

    /**
     * Specification:
     * - Absolute URL PayPal sends the buyer to after cancelling, when the checkout did not provide one.
     *
     * @api
     */
    public const string CANCEL_URL = 'PAYPAL:CANCEL_URL';

    /**
     * Specification:
     * - Enables the PayPal Express buttons (`PaypalExpressButtonWidget`). Defaults to `true`.
     * - Switch off to hide the buttons without removing the widget from the templates.
     *
     * @api
     */
    public const string EXPRESS_CHECKOUT_ENABLED = 'PAYPAL:EXPRESS_CHECKOUT_ENABLED';

    /**
     * Specification:
     * - Enables Pay Later: the Pay Later button next to the Express buttons and `PaypalPayLaterMessageWidget`.
     * - Defaults to `true`. PayPal only shows offers the merchant account, currency and amount are eligible for.
     *
     * @api
     */
    public const string PAY_LATER_ENABLED = 'PAYPAL:PAY_LATER_ENABLED';
}
