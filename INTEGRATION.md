# Integration guide

Step-by-step integration of `mihai-stana/spryker-paypal` into a Spryker project. Every step was verified in a
`spryker-shop/b2c-demo-shop` 202610.0 against the PayPal sandbox.

## What to integrate

| You want | Steps |
|---|---|
| Redirect checkout in Yves | 1, 2, 3, 4, 5 |
| PayPal Express buttons and Pay Later in Yves | 1–5, 6, 7 |
| Headless checkout (legacy Glue REST API) | 1, 2, 3, 4, 8 |
| Headless PayPal Express | 1–4, 8, 9 |
| Typed confirmation resource on the Storefront API (API Platform) | 10 |

Prerequisites:

- PHP 8.3 or 8.4, Spryker 202512 or newer (see the compatibility matrix in the [README](README.md#compatibility)).
- A PayPal REST app ([developer.paypal.com](https://developer.paypal.com) → Apps & Credentials, type *Merchant*)
  with its client id and secret, one for sandbox and one for live.

## 1. Installation

```bash
composer require mihai-stana/spryker-paypal
```

Add `MihaiStana` to the core namespaces so the Spryker locator, Twig and the router resolve the module:

```php
// config/Shared/config_default.php
$config[KernelConstants::CORE_NAMESPACES] = [
    'SprykerShop',
    'SprykerEco',
    'Spryker',
    'SprykerSdk',
    'MihaiStana',
];
```

Generate transfers and create the tables (`spy_msp_paypal_payment`, `spy_msp_paypal_payment_transaction`,
`spy_msp_paypal_webhook_event`):

```bash
console transfer:generate
console propel:install
```

## 2. Configuration

```php
// config/Shared/config_default.php
use MihaiStana\Shared\Paypal\PaypalConstants;

$config[PaypalConstants::CLIENT_ID] = getenv('SPRYKER_PAYPAL_CLIENT_ID') ?: '';
$config[PaypalConstants::CLIENT_SECRET] = getenv('SPRYKER_PAYPAL_CLIENT_SECRET') ?: '';
$config[PaypalConstants::ENVIRONMENT] = getenv('SPRYKER_PAYPAL_ENVIRONMENT') ?: 'sandbox';
$config[PaypalConstants::PAYMENT_INTENT] = 'CAPTURE';
$config[PaypalConstants::WEBHOOK_ID] = getenv('SPRYKER_PAYPAL_WEBHOOK_ID') ?: '';
```

| Constant | Default | Purpose |
|---|---|---|
| `CLIENT_ID` | empty | REST app client id. Also used by the JS SDK in the browser (public by design). |
| `CLIENT_SECRET` | empty | REST app secret. Only read in Zed. |
| `ENVIRONMENT` | `sandbox` | `sandbox` or `live`; selects API host and approve pages. |
| `API_BASE_URL` | per environment | Override for a mock server in tests. |
| `API_TIMEOUT` | `30` | Request timeout in seconds. |
| `PAYMENT_INTENT` | `CAPTURE` | `CAPTURE` or `AUTHORIZE`; must match the OMS process (step 3). |
| `BRAND_NAME` | PayPal account name | Shown on the PayPal pages. |
| `WEBHOOK_ID` | empty | Id of the webhook in the PayPal app; webhooks are rejected while empty (step 4). |
| `RETURN_URL`, `CANCEL_URL` | empty | Headless only: frontend pages PayPal sends the buyer back to (step 8). |
| `EXPRESS_CHECKOUT_ENABLED` | `true` | Shows the Express buttons (step 6). |
| `PAY_LATER_ENABLED` | `true` | Pay Later button and messages (step 7). |

Keep the secret out of the repository: environment variables in deployed environments, a git-ignored
`config/Shared/config_local.php` on developer machines.

Allow redirects to PayPal (required with `KernelConstants::STRICT_DOMAIN_REDIRECT`):

```php
$config[KernelConstants::DOMAIN_WHITELIST][] = 'www.paypal.com';
$config[KernelConstants::DOMAIN_WHITELIST][] = 'www.sandbox.paypal.com';
```

The OAuth access token is cached in the key-value storage (Redis/Valkey) until shortly before it expires. API calls
are logged with method, path, status and duration; bodies are logged with tokens, secrets and payment details masked.

## 3. Zed: checkout, OMS and data

### Checkout plugins

```php
// src/Pyz/Zed/Checkout/CheckoutDependencyProvider.php

// getCheckoutOrderSavers()
new \MihaiStana\Zed\Paypal\Communication\Plugin\Checkout\PaypalCheckoutDoSaveOrderPlugin(),

// getCheckoutPostHooks()
new \MihaiStana\Zed\Paypal\Communication\Plugin\Checkout\PaypalCheckoutPostSavePlugin(),
```

The saver stores the PayPal payment with the order. The post-save hook creates the PayPal order and sets the redirect
to PayPal (redirect checkout), or updates the approved Express order to the final amount and redirects to the return
URL (Express).

### OMS

```php
// src/Pyz/Zed/Oms/OmsDependencyProvider.php

// extendCommandPlugins()
$commandCollection->add(new PaypalSyncPaymentCommandPlugin(), 'Paypal/SyncPayment');
$commandCollection->add(new PaypalCaptureAuthorizationCommandPlugin(), 'Paypal/CaptureAuthorization');
$commandCollection->add(new PaypalVoidAuthorizationCommandPlugin(), 'Paypal/VoidAuthorization');
$commandCollection->add(new PaypalRefundCommandPlugin(), 'Paypal/Refund');

// extendConditionPlugins()
$conditionCollection->add(new PaypalIsCapturedConditionPlugin(), 'Paypal/IsCaptured');
$conditionCollection->add(new PaypalIsCapturePendingConditionPlugin(), 'Paypal/IsCapturePending');
$conditionCollection->add(new PaypalIsAuthorizedConditionPlugin(), 'Paypal/IsAuthorized');
$conditionCollection->add(new PaypalIsPaymentFailedConditionPlugin(), 'Paypal/IsPaymentFailed');
$conditionCollection->add(new PaypalIsVoidedConditionPlugin(), 'Paypal/IsVoided');
$conditionCollection->add(new PaypalIsRefundSuccessfulConditionPlugin(), 'Paypal/IsRefundSuccessful');
```

The plugins live in `MihaiStana\Zed\Paypal\Communication\Plugin\Oms\Command` and `...\Oms\Condition`.

Two processes ship in `config/Zed/oms`:

| Process | Intent | Flow |
|---|---|---|
| `PaypalCapture01` | `CAPTURE` | Charged when the buyer completes the payment |
| `PaypalAuthorize01` | `AUTHORIZE` | Authorized at checkout; manual `capture` or `void` in the Back Office; unused authorizations are voided after 28 days |

```php
// config/Shared/config_default.php
$config[OmsConstants::PROCESS_LOCATION][] = APPLICATION_ROOT_DIR . '/vendor/mihai-stana/spryker-paypal/config/Zed/oms';
$config[OmsConstants::ACTIVE_PROCESSES][] = 'PaypalCapture01';
$config[SalesConstants::PAYMENT_METHOD_STATEMACHINE_MAPPING][\MihaiStana\Shared\Paypal\PaypalConfig::PAYMENT_METHOD_PAYPAL] = 'PaypalCapture01';
```

Use the process matching `PAYMENT_INTENT`. To change the fulfillment part (`ship`, `deliver`, `close`), copy the XML into
your project's process location and adapt it; keep the payment states and the `Paypal/*` commands and conditions.

How a payment reaches its final state:

1. The return URL (or a webhook) completes the PayPal order right away.
2. Items wait in `payment pending`; `oms:check-condition` (a cron job in every Spryker project) moves them on as soon as
   the payment status changes.
3. After one hour without news, `Paypal/SyncPayment` asks PayPal for the order and completes it if the buyer approved
   it but never came back. Otherwise the order expires and is cancelled, releasing the stock reservation.

All mutating PayPal calls carry a `PayPal-Request-Id`, and completed payments are never captured twice, so the return
URL, webhooks and the OMS can safely race. Only payments in status `created` or `approved` are ever captured; failed
payments are cancelled by the OMS and never charged afterwards.

Refunds: trigger `refund` on paid items in the Back Office. The amount is computed per item by
`RefundFacade::calculateRefund()` with the project's refund calculator plugins, sent to PayPal as a partial refund of the
capture and stored as Spryker refund. A failed refund stays in `refund failed` and can be retried with `retry refund`.

### Payment method and translations

Append the rows of `data/import/payment_method.csv`, `data/import/payment_method_store.csv` (adapt the stores) and
`data/import/glossary.csv` to your import files, then:

```bash
console data:import:payment-method
console data:import:payment-method-store
console data:import:glossary
```

The payment method key is `paypal`, provider `Paypal`, name `PayPal`.

### Zed gateway routes

```bash
console router:cache:warm-up:backend-gateway
```

The backend gateway caches its routes. Without this, Yves and Glue cannot reach the Zed gateway actions of this module
(`/paypal/gateway/*`) and answer with a 404 from Zed.

## 4. Webhooks

Optional but recommended: webhooks complete payments of buyers who closed the browser before returning to the shop, and
update captures PayPal held for review.

1. Register the endpoint. Yves: the route provider from step 5 adds `POST /paypal/webhook`. Shops without a public
   Yves register it on the Glue Storefront API application instead:

   ```php
   // src/Pyz/Glue/GlueStorefrontApiApplication/GlueStorefrontApiApplicationDependencyProvider.php
   protected function getRouteProviderPlugins(): array
   {
       return [
           new \MihaiStana\Glue\Paypal\Plugin\GlueStorefrontApiApplication\PaypalWebhookRouteProviderPlugin(),
       ];
   }
   ```

2. In the PayPal app, add a webhook with `https://<yves-or-glue-storefront-host>/paypal/webhook` and the events
   `CHECKOUT.ORDER.APPROVED`, `CHECKOUT.ORDER.COMPLETED`, `PAYMENT.AUTHORIZATION.CREATED`, `PAYMENT.AUTHORIZATION.VOIDED`,
   `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.PENDING`, `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.DECLINED`.

3. Set `PaypalConstants::WEBHOOK_ID` to the id PayPal shows for the webhook.

How events are handled:

- The signature is verified with PayPal's `verify-webhook-signature` API, passing the received body byte for byte.
  Events are rejected and not stored while `WEBHOOK_ID` is empty or when verification fails.
- Verified events are stored once per event id in `spy_msp_paypal_webhook_event`; redeliveries are skipped unless the
  previous processing failed.
- Handled events synchronize the related payment from PayPal. Events for orders of other shops are stored as `ignored`.
- The endpoint always answers HTTP 200 and never logs the payload. Missed events are covered by `Paypal/SyncPayment`.

There is no API Platform webhook: Spryker's API Platform integration requires a JSON:API body on every `POST`, which
PayPal does not send.

## 5. Yves: redirect checkout

```php
// src/Pyz/Yves/Router/RouterDependencyProvider.php, getRouteProvider()
new \MihaiStana\Yves\Paypal\Plugin\Router\PaypalRouteProviderPlugin(),

// src/Pyz/Yves/CheckoutPage/CheckoutPageDependencyProvider.php
$container->extend(static::PAYMENT_SUB_FORMS, function (SubFormPluginCollection $subForms) {
    $subForms->add(new \MihaiStana\Yves\Paypal\Plugin\StepEngine\PaypalSubFormPlugin());

    return $subForms;
});
$container->extend(static::PAYMENT_METHOD_HANDLER, function (StepHandlerPluginCollection $handlers) {
    $handlers->add(
        new \MihaiStana\Yves\Paypal\Plugin\StepEngine\PaypalStepHandlerPlugin(),
        \MihaiStana\Shared\Paypal\PaypalConfig::PAYMENT_METHOD_PAYPAL,
    );

    return $handlers;
});
```

The route provider adds `/paypal/return`, `/paypal/cancel`, `/paypal/webhook` and the Express endpoints. Warm the Yves
router cache (see [Troubleshooting](#yves-route-not-found-in-twig) for code buckets):

```bash
vendor/bin/yves router:cache:warm-up
```

Optional: show a short description under the payment option by adding `'Paypal/paypal': ['paypal', 'Paypal']` to the
`customForms` map of your `CheckoutPage/Theme/default/views/payment/payment.twig`.

Buyer flow:

- Placing the order creates the PayPal order and redirects the buyer to PayPal. The approve link is only followed when
  its host is `www.paypal.com` or `www.sandbox.paypal.com`.
- `/paypal/return` completes the payment and shows the checkout success page. When PayPal declines the funding source
  (`INSTRUMENT_DECLINED`) or asks the buyer to confirm again (`PAYER_ACTION_REQUIRED`), the buyer is sent back to
  PayPal; other errors lead to the cart with `paypal.checkout.error.payment-failed`.
- `/paypal/cancel` leads to the cart. The order is not cancelled right away (the buyer could still pay on PayPal);
  unpaid orders are cancelled by the OMS. In both cases the cart is detached from the unpaid order, so the next
  checkout places a new one.
- When the PayPal order cannot be created (PayPal down, wrong credentials) the checkout shows
  `paypal.checkout.error.create-order` and keeps the cart; the order already placed is cancelled by the OMS.

## 6. Yves: PayPal Express

PayPal buttons on the cart page (PayPal JS SDK). The buyer approves in the PayPal popup, the shop takes email, name and
shipping address from PayPal, and the checkout continues at the shipment step with PayPal selected.

```php
// src/Pyz/Yves/ShopApplication/ShopApplicationDependencyProvider.php, getGlobalWidgets()
\MihaiStana\Yves\Paypal\Widget\PaypalExpressButtonWidget::class,
```

```twig
{# cart page, e.g. next to the checkout button in cart-summary.twig #}
{% widget 'PaypalExpressButtonWidget' only %}{% endwidget %}
```

Import `paypal.express.error.approval` from `data/import/glossary.csv` and warm the Yves router cache for every code
bucket.

The buttons are hidden while the cart is empty, `CLIENT_ID` is empty or `EXPRESS_CHECKOUT_ENABLED` is `false`. The SDK
is loaded once per page under its own `data-namespace`, so other PayPal integrations on the page do not collide. If the
shop sends a `Content-Security-Policy` with `script-src`, `frame-src`, `connect-src` or `img-src`, allow
`https://*.paypal.com` and `https://*.paypalobjects.com`.

Flow:

1. `POST /paypal/express/create-order` creates the PayPal order from the cart (address chosen on PayPal, buyer confirms
   in the shop) and remembers its id on the quote.
2. `POST /paypal/express/approve` only accepts that id. Zed reads the order from PayPal, requires `APPROVED`, the cart
   currency and a shipping address, and fills the quote: guest customer (logged-in customers are kept), the shipping
   address on every item and as billing address, PayPal as payment.
3. The buyer selects the shipment method and places the order. The PayPal order is updated to the final amount
   (shipping included), items, shipping address and order reference, and the buyer passes `/paypal/return`, which
   captures or authorizes like the redirect flow. If PayPal wants the buyer to confirm the changed amount (seen with
   Pay Later), `/paypal/return` sends the buyer to PayPal once more.

Both endpoints require `Content-Type: application/json`, which browsers only send cross-site after a CORS preflight that
Yves does not answer.

Failure handling:

- Approval rejected (other order, not approved, other currency): `paypal.express.error.approval`, back to the cart.
- The amount update fails: the payment fails and is never captured; the buyer sees the failure from `/paypal/return`
  and the OMS cancels the order.
- If the buyer changes the cart after approval and the project registers `RemovePaymentCartPostSavePlugin` (the demo
  shops do), the payment is dropped and the checkout falls back to the redirect flow. Without it, the approved order is
  updated to the new amount.

PayPal sends street and house number in one line; see [Customization](#11-customization) for the address mapping.

## 7. Yves: Pay Later

With `PAY_LATER_ENABLED` (default) the Express buttons also offer Pay Later ("Später bezahlen", "Pay in 4", depending
on the market). It uses the Express flow; nothing else to integrate.

The Pay Later message ("Pay in 30 days", installments) is a separate widget for an amount in minor units:

```php
// getGlobalWidgets()
\MihaiStana\Yves\Paypal\Widget\PaypalPayLaterMessageWidget::class,
```

```twig
{# product detail page, below the price #}
{% widget 'PaypalPayLaterMessageWidget' args [data.product.price, 'product'] only %}{% endwidget %}

{# cart summary #}
{% widget 'PaypalPayLaterMessageWidget' args [data.cart.totals.grandTotal, 'cart'] only %}{% endwidget %}
```

PayPal decides from the merchant account country, the currency and the amount which offer to show, and renders nothing
when none applies. In the redirect checkout PayPal offers Pay Later on its own page when the buyer is eligible.

## 8. Headless checkout (legacy Glue REST API)

The Zed plugins of step 3 serve Glue checkouts as well. Additionally register the payment updater for
`POST /order-payments`:

```php
// src/Pyz/Zed/OrderPaymentsRestApi/OrderPaymentsRestApiDependencyProvider.php
protected function getOrderPaymentUpdaterPlugins(): array
{
    return [
        new \MihaiStana\Zed\Paypal\Communication\Plugin\OrderPaymentsRestApi\PaypalOrderPaymentUpdaterPlugin(),
    ];
}
```

`OrderPaymentsResourceRoutePlugin` must be registered in the `GlueApplicationDependencyProvider` (it is in the demo
shops). Configure the frontend pages PayPal returns to; they are fixed in configuration, so API clients cannot redirect
buyers to arbitrary URLs:

```php
$config[PaypalConstants::RETURN_URL] = 'https://shop.example.com/checkout/paypal/return';
$config[PaypalConstants::CANCEL_URL] = 'https://shop.example.com/checkout/paypal/cancel';
```

Frontend flow:

1. `POST /checkout-data?include=payment-methods` lists PayPal (`paymentProviderName: Paypal`, `paymentMethodName: PayPal`).
2. `POST /checkout` with `"payments": [{"paymentProviderName": "Paypal", "paymentMethodName": "PayPal"}]`. The response
   has `isExternalRedirect: true` and the PayPal approve link in `redirectUrl`; send the buyer there. If PayPal is
   unavailable the response is `422` with `paypal.checkout.error.create-order`.
3. PayPal sends the buyer to `RETURN_URL?token=<PayPal order id>&PayerID=...`. Confirm the payment:

   ```http
   POST /order-payments
   {"data": {"type": "order-payments", "attributes": {
       "paymentIdentifier": "<token>",
       "dataPayload": [{"provider": "Paypal"}]
   }}}
   ```

   `dataPayload.paymentStatus` in the response (or `paymentStatus` of `/paypal-payment-confirmations`, step 10):

   | `paymentStatus` | Meaning | Frontend action |
   |---|---|---|
   | `completed` | Captured or authorized | Show the confirmation for `orderReference` |
   | `declined` | PayPal declined the funding source or wants the buyer to confirm again | Send the buyer to `approveUrl` |
   | `failed` | Payment failed (`errorName` from PayPal) | Show an error; the OMS cancels the order |

   A `422 Order payment is not updated` means no payment exists for the token. The call is idempotent.
4. On `CANCEL_URL` show the cart; the unpaid order is expired by the OMS.

## 9. Headless PayPal Express

```php
// src/Pyz/Glue/GlueApplication/GlueApplicationDependencyProvider.php, getResourceRoutePlugins()
new \MihaiStana\Glue\Paypal\Plugin\GlueApplication\PaypalExpressOrdersResourceRoutePlugin(),
new \MihaiStana\Glue\Paypal\Plugin\GlueApplication\PaypalExpressApprovalsResourceRoutePlugin(),
```

Both resources work for customer carts (access token) and guest carts (`X-Anonymous-Customer-Unique-Id`). The
frontend renders the JS SDK buttons itself (`client-id`, cart currency, `intent=capture|authorize`, `commit=false`,
`components=buttons,messages`, `enable-funding=paylater`) and wires them like this:

1. `createOrder` callback:

   ```http
   POST /paypal-express-orders
   {"data": {"type": "paypal-express-orders", "attributes": {"cartId": "<cart uuid>"}}}
   ```

   Return `data.id` (the PayPal order id) to the SDK.

2. `onApprove` callback:

   ```http
   POST /paypal-express-approvals
   {"data": {"type": "paypal-express-approvals", "attributes": {"cartId": "<cart uuid>", "paypalOrderId": "<orderID>"}}}
   ```

   The response contains `customer` (salutation, names, email) and `shippingAddress`. The Glue checkout requires
   `phone` and `address2` (house number): PayPal only sends a phone when the PayPal app asks buyers for one, and some
   addresses have no house number, so ask the buyer for what is missing.

3. Place the order with the PayPal order id in the payment:

   ```http
   POST /checkout
   {"data": {"type": "checkout", "attributes": {
       "idCart": "<cart uuid>", "customer": {...}, "billingAddress": {...},
       "shipments": [{"items": [...], "shippingAddress": {...}, "idShipmentMethod": 1}],
       "payments": [{"paymentProviderName": "Paypal", "paymentMethodName": "PayPal",
                     "paypal": {"paypalOrderId": "<orderID>"}}]
   }}}
   ```

   The PayPal order is updated to the final amount and `redirectUrl` is `RETURN_URL?token=<orderID>`. Continue like the
   redirect flow (step 8, point 3).

The PayPal order stores the cart uuid as `custom_id` until the order is placed. The approval and the amount update
require it to match the cart, so a client cannot pay its cart with an order another buyer approved.

There is no API Platform variant: carts and checkout are only on the legacy Glue API up to 202610.

## 10. Storefront API (API Platform)

Projects with Spryker's API Platform integration get a typed confirmation resource instead of `/order-payments`:

```http
POST /paypal-payment-confirmations
{"data": {"type": "paypal-payment-confirmations", "attributes": {"paymentIdentifier": "<token>"}}}
```

```json
{"data": {"id": "<token>", "type": "paypal-payment-confirmations", "attributes": {
    "paymentIdentifier": "<token>", "paymentStatus": "completed", "orderReference": "DE--1",
    "approveUrl": null, "errorName": null}}}
```

Unknown tokens answer `404`, a missing `paymentIdentifier` answers `422`.

1. Add the package to the schema source directories of the application serving the storefront API type
   (`config/Glue/packages/spryker_api_platform.php` and/or `config/GlueStorefront/packages/spryker_api_platform.php`):

   ```php
   $sprykerApiPlatform->sourceDirectories([
       'src/Pyz',
       'vendor/spryker',
       // ...
       'vendor/mihai-stana',
   ]);
   ```

2. Generate the resources and warm the caches:

   ```bash
   glue api:generate storefront
   glue cache:warmup
   ```

The processor reads the PayPal client from the module's Glue factory: Spryker only registers clients of Spryker and
project modules in the Symfony container.

If API Platform runs only on the Glue application, register `SymfonyFrameworkRouterPlugin` only there. The Glue and
GlueStorefront applications share `Pyz\Glue\Router\RouterDependencyProvider`, and GlueStorefront has no Symfony
router, so every GlueStorefront request (including the webhook) would fail:

```php
protected function getRouterPlugins(): array
{
    $routerPlugins = [new GlueRouterPlugin()];

    if (APPLICATION === 'GLUE') {
        $routerPlugins[] = new SymfonyFrameworkRouterPlugin();
    }

    return $routerPlugins;
}
```

## 11. Customization

| What | How |
|---|---|
| Street and house number of Express addresses | `PaypalExpressAddressMapper` splits a trailing (`Unter den Linden 1`) or leading (`10 Downing Street`) house number into `address2` and keeps lines without a number in `address1`. Override `PaypalBusinessFactory::createPaypalExpressAddressMapper()` for other conventions. |
| Salutation of Express buyers | PayPal provides none; `PaypalConfig::getExpressSalutation()` returns `n/a`. |
| Line items sent to PayPal | `PaypalConfig::isItemDetailsEnabled()`; disable to send totals only. |
| Approve hosts | `PaypalConfig::getApproveUrlHosts()`. |
| Fulfillment part of the OMS | Copy the process XML into your project (step 3). |
| Texts | Glossary keys `paypal.*` in `data/import/glossary.csv` (`en_US`, `de_DE`). |

Extend the `PaypalConfig` and `PaypalBusinessFactory` classes in `Pyz` like any Spryker module.

## 12. Verification

With sandbox credentials and a sandbox buyer account (developer.paypal.com → Sandbox → Accounts, type *Personal*):

1. Yves checkout with PayPal: approve on PayPal, back on the success page; `spy_msp_paypal_payment.status` is
   `captured` (or `authorized`), and after `console oms:check-condition` the items are `paid` (or `authorized`).
2. Cancel on the PayPal page: back in the cart, a new checkout works.
3. Express: button on the cart, approve in the popup, shipment step with the PayPal address, success page.
4. Refund from the Back Office: refund transaction in `spy_msp_paypal_payment_transaction`, items `refunded`.
5. Webhooks (with a public URL): `spy_msp_paypal_webhook_event` rows with status `processed`.

## 13. Troubleshooting

### PayPal is not offered in the checkout

The payment method or its store relation is not imported, or the OMS mapping is missing. Check
`spy_payment_method` (`paypal`, active) and `SalesConstants::PAYMENT_METHOD_STATEMACHINE_MAPPING`.

### Yves or Glue get a 404 from Zed for `/paypal/gateway/...`

Run `console router:cache:warm-up:backend-gateway` after installing or updating the module.

### Yves: route not found in Twig

`Route 'paypal-express-create-order' not found` while rendering a page: the Yves router cache is per code bucket, and
in projects where the code bucket comes from the URL (`/DE/...`), each bucket has its own cache. Warm all of them, e.g.
`SPRYKER_CODE_BUCKET=DE vendor/bin/yves router:cache:warm-up`. Matching requests still works without the cache in
development, so the endpoints answer while the widget fails to render.

### The checkout redirects to PayPal and the shop rejects the redirect

Add the PayPal hosts to `KernelConstants::DOMAIN_WHITELIST` (step 2).

### Webhooks answer `invalid_signature`

Events sent with the dashboard's "Webhooks simulator" cannot be verified by PayPal; test with real sandbox payments.
Otherwise check `WEBHOOK_ID` and that the endpoint receives the body unchanged (no proxy rewriting JSON).

### Local webhooks through ngrok answer 502

The Spryker Docker gateway routes by host name. Rewrite it:
`ngrok http --host-header=yves.example.local yves.example.local:80` and register `https://<tunnel>/paypal/webhook`.

### Orders stay in `payment pending`

`oms:check-condition` is not running. It is a standard Spryker cron job; run it manually in development.

### Headless checkout: `4302 Provided address is not valid`

The Glue checkout requires `phone` and `address2` in shipping addresses. Ask the buyer when PayPal does not provide them.

### API Platform resource not generated

The schema finder ignores symlinked directories, so composer `path` repositories with `symlink: true` are skipped.
List the real package directory in `sourceDirectories()` during development, then run `glue api:generate storefront`.

### Long API log lines are cut

PHP-FPM truncates log lines at 1024 characters by default. Every PayPal call is also stored in
`spy_msp_paypal_payment_transaction` with its status and error.

## Known naming constraints

The module is called `Paypal`. Spryker resolves modules by name across namespaces, so:

- A project module `Pyz\Zed\Paypal` (or `Pyz\Yves\Paypal`, ...) is treated as an extension of this module and overrides
  its facade, factory, config and dependency provider. Rename such project modules before installing.
- Transfers of this package start with `Paypal`. Another module defining transfers with the same names and different
  property types makes `console transfer:generate` fail.

Database tables use the `spy_msp_paypal_` prefix to stay clear of other PayPal integrations.
