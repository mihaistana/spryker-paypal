# Changelog

All notable changes to `mihai-stana/spryker-paypal`. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.2] - 2026-12-03

First release. Public API: facade, client, plugins, widgets, Glue resources, configuration constants, transfers and
the `spy_msp_paypal_*` schema.

### Added

- PayPal REST client in Zed (Orders v2, Payments v2): OAuth with token cache, `PayPal-Request-Id` on every mutating
  call, API log with masked credentials and payment data.
- Persistence: `spy_msp_paypal_payment`, `spy_msp_paypal_payment_transaction`, `spy_msp_paypal_webhook_event`.
- OMS processes `PaypalCapture01` (intent `CAPTURE`) and `PaypalAuthorize01` (intent `AUTHORIZE`) with commands for
  sync, capture, void and refund, payment status conditions and a synchronization fallback for buyers who never return
  from PayPal.
- Yves redirect checkout: payment sub form and step handler, `/paypal/return` and `/paypal/cancel`, redirect to PayPal
  from the checkout post-save hook.
- PayPal Express in Yves: `PaypalExpressButtonWidget` (JS SDK buttons), `POST /paypal/express/create-order` and
  `POST /paypal/express/approve`; the checkout continues at the shipment step with the PayPal buyer and address.
- Pay Later: Pay Later button in the Express buttons and `PaypalPayLaterMessageWidget` for product and cart pages.
- Headless checkout on the legacy Glue API: approve link in the `POST /checkout` response and confirmation with
  `POST /order-payments` (`PaypalOrderPaymentUpdaterPlugin`).
- Headless PayPal Express: `POST /paypal-express-orders`, `POST /paypal-express-approvals` and
  `payments[].paypal.paypalOrderId` in `POST /checkout`, for customer and guest carts.
- Storefront API (API Platform) resource `paypal-payment-confirmations`.
- Webhooks verified with PayPal's signature API, stored once per event id, on Yves or on the Glue Storefront API.
- Payment method and glossary import files (`en_US`, `de_DE`).

[1.0.2]: https://github.com/mihaistana/spryker-paypal/releases/tag/v1.0.2
