<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal;

use MihaiStana\Shared\Paypal\PaypalConfig as SharedPaypalConfig;
use MihaiStana\Shared\Paypal\PaypalConstants;
use Spryker\Zed\Kernel\AbstractBundleConfig;

/**
 * @method \MihaiStana\Shared\Paypal\PaypalConfig getSharedConfig()
 */
class PaypalConfig extends AbstractBundleConfig
{
    public const string PAYMENT_STATUS_NEW = 'new';

    public const string PAYMENT_STATUS_CREATED = 'created';

    public const string PAYMENT_STATUS_CREATE_FAILED = 'create_failed';

    public const string PAYMENT_STATUS_APPROVED = 'approved';

    public const string PAYMENT_STATUS_AUTHORIZED = 'authorized';

    public const string PAYMENT_STATUS_AUTHORIZATION_PENDING = 'authorization_pending';

    public const string PAYMENT_STATUS_AUTHORIZATION_FAILED = 'authorization_failed';

    public const string PAYMENT_STATUS_CAPTURED = 'captured';

    public const string PAYMENT_STATUS_CAPTURE_PENDING = 'capture_pending';

    public const string PAYMENT_STATUS_CAPTURE_FAILED = 'capture_failed';

    public const string PAYMENT_STATUS_VOIDED = 'voided';

    public const string PAYMENT_STATUS_REFUNDED = 'refunded';

    public const string PAYMENT_STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    /**
     * Statuses after which the PayPal order must not be captured or authorized again.
     *
     * @var list<string>
     */
    public const array PAYMENT_STATUSES_COMPLETED = [
        self::PAYMENT_STATUS_AUTHORIZED,
        self::PAYMENT_STATUS_AUTHORIZATION_PENDING,
        self::PAYMENT_STATUS_CAPTURED,
        self::PAYMENT_STATUS_CAPTURE_PENDING,
        self::PAYMENT_STATUS_VOIDED,
        self::PAYMENT_STATUS_REFUNDED,
        self::PAYMENT_STATUS_PARTIALLY_REFUNDED,
    ];

    /**
     * @var list<string>
     */
    public const array PAYMENT_STATUSES_FAILED = [
        self::PAYMENT_STATUS_CREATE_FAILED,
        self::PAYMENT_STATUS_AUTHORIZATION_FAILED,
        self::PAYMENT_STATUS_CAPTURE_FAILED,
    ];

    public const string TRANSACTION_TYPE_CREATE_ORDER = 'create_order';

    public const string TRANSACTION_TYPE_AUTHORIZE = 'authorize';

    public const string TRANSACTION_TYPE_CAPTURE = 'capture';

    public const string TRANSACTION_TYPE_SYNC = 'sync';

    public const string TRANSACTION_TYPE_VOID = 'void';

    public const string TRANSACTION_TYPE_REFUND = 'refund';

    public const string TRANSACTION_TYPE_PATCH_ORDER = 'patch_order';

    /**
     * PayPal order status after the buyer approved the payment.
     */
    public const string PAYPAL_ORDER_STATUS_APPROVED = 'APPROVED';

    /**
     * Payments the synchronizer may still complete when PayPal reports the order as approved.
     * Express payments stay `new` until their amount is updated; failed payments are cancelled by the OMS.
     *
     * @var list<string>
     */
    public const array PAYMENT_STATUSES_COMPLETABLE = [
        self::PAYMENT_STATUS_CREATED,
        self::PAYMENT_STATUS_APPROVED,
    ];

    public const string WEBHOOK_STATUS_RECEIVED = 'received';

    public const string WEBHOOK_STATUS_PROCESSED = 'processed';

    public const string WEBHOOK_STATUS_IGNORED = 'ignored';

    public const string WEBHOOK_STATUS_FAILED = 'failed';

    public const string WEBHOOK_STATUS_DUPLICATE = 'duplicate';

    public const string WEBHOOK_STATUS_INVALID_PAYLOAD = 'invalid_payload';

    public const string WEBHOOK_STATUS_INVALID_SIGNATURE = 'invalid_signature';

    public const string WEBHOOK_STATUS_NOT_CONFIGURED = 'not_configured';

    /**
     * @var list<string>
     */
    protected const array HANDLED_WEBHOOK_EVENT_TYPES = [
        'CHECKOUT.ORDER.APPROVED',
        'CHECKOUT.ORDER.COMPLETED',
        'PAYMENT.AUTHORIZATION.CREATED',
        'PAYMENT.AUTHORIZATION.VOIDED',
        'PAYMENT.CAPTURE.COMPLETED',
        'PAYMENT.CAPTURE.PENDING',
        'PAYMENT.CAPTURE.DENIED',
        'PAYMENT.CAPTURE.DECLINED',
    ];

    protected const string ENVIRONMENT_SANDBOX = 'sandbox';

    protected const string ENVIRONMENT_LIVE = 'live';

    /**
     * @var array<string, string>
     */
    protected const array CHECKOUT_NOW_URL_PATTERNS = [
        self::ENVIRONMENT_SANDBOX => 'https://www.sandbox.paypal.com/checkoutnow?token=%s',
        self::ENVIRONMENT_LIVE => 'https://www.paypal.com/checkoutnow?token=%s',
    ];

    protected const array API_BASE_URLS = [
        self::ENVIRONMENT_SANDBOX => 'https://api-m.sandbox.paypal.com',
        self::ENVIRONMENT_LIVE => 'https://api-m.paypal.com',
    ];

    protected const int DEFAULT_API_TIMEOUT = 30;

    protected const int DEFAULT_CONNECT_TIMEOUT = 10;

    protected const int ACCESS_TOKEN_EXPIRY_BUFFER_SECONDS = 300;

    protected const string ACCESS_TOKEN_STORAGE_KEY_PREFIX = 'paypal:access_token:';

    protected const string SHIPMENT_EXPENSE_TYPE = 'SHIPMENT_EXPENSE_TYPE';

    protected const string PRICE_MODE_NET = 'NET_MODE';

    protected const string DEFAULT_LOCALE = 'en-US';

    protected const int ITEM_NAME_MAX_LENGTH = 127;

    protected const int ITEM_SKU_MAX_LENGTH = 127;

    protected const int ADDRESS_LINE_MAX_LENGTH = 300;

    protected const int REFERENCE_MAX_LENGTH = 127;

    /**
     * @var list<string>
     */
    protected const array APPROVE_URL_HOSTS = ['www.paypal.com', 'www.sandbox.paypal.com'];

    protected const string GLOSSARY_KEY_CREATE_ORDER_ERROR = 'paypal.checkout.error.create-order';

    protected const string GLOSSARY_KEY_EXPRESS_ERROR = 'paypal.express.error.approval';

    protected const string DEFAULT_SALUTATION = 'n/a';

    protected const string ORDER_PAYMENT_PROVIDER_KEY = 'provider';

    /**
     * Case-insensitive substrings of keys whose values are masked in API logs.
     *
     * @var list<string>
     */
    protected const array SENSITIVE_LOG_KEY_PARTS = [
        'key',
        'secret',
        'token',
        'password',
        'authorization',
        'card',
        'cvv',
        'pan',
        'iban',
        'email',
        'phone',
    ];

    /**
     * @api
     */
    public function getClientId(): string
    {
        return $this->get(PaypalConstants::CLIENT_ID);
    }

    /**
     * @api
     */
    public function getClientSecret(): string
    {
        return $this->get(PaypalConstants::CLIENT_SECRET);
    }

    /**
     * Specification:
     * - Returns `PaypalConstants::API_BASE_URL` when set, otherwise the URL of the configured environment.
     * - Defaults to the sandbox environment.
     *
     * @api
     */
    public function getApiBaseUrl(): string
    {
        $apiBaseUrl = (string)$this->get(PaypalConstants::API_BASE_URL, '');

        if ($apiBaseUrl !== '') {
            return rtrim($apiBaseUrl, '/');
        }

        $environment = (string)$this->get(PaypalConstants::ENVIRONMENT, static::ENVIRONMENT_SANDBOX);

        return static::API_BASE_URLS[$environment] ?? static::API_BASE_URLS[static::ENVIRONMENT_SANDBOX];
    }

    /**
     * Specification:
     * - Approve page of a PayPal order in the configured environment.
     * - Used for express orders, which are approved in the JS SDK popup and have no approve link of their own,
     *   when PayPal asks the buyer to confirm again (`PAYER_ACTION_REQUIRED`, e.g. Pay Later after an amount change).
     *
     * @api
     */
    public function getCheckoutNowUrl(string $paypalOrderId): string
    {
        $environment = (string)$this->get(PaypalConstants::ENVIRONMENT, static::ENVIRONMENT_SANDBOX);
        $pattern = static::CHECKOUT_NOW_URL_PATTERNS[$environment] ?? static::CHECKOUT_NOW_URL_PATTERNS[static::ENVIRONMENT_SANDBOX];

        return sprintf($pattern, rawurlencode($paypalOrderId));
    }

    /**
     * @api
     */
    public function getApiTimeout(): int
    {
        return (int)$this->get(PaypalConstants::API_TIMEOUT, static::DEFAULT_API_TIMEOUT);
    }

    /**
     * @api
     */
    public function getConnectTimeout(): int
    {
        return static::DEFAULT_CONNECT_TIMEOUT;
    }

    /**
     * Specification:
     * - Returns `CAPTURE` or `AUTHORIZE`; any other configured value falls back to `CAPTURE`.
     *
     * @api
     */
    public function getPaymentIntent(): string
    {
        $intent = strtoupper((string)$this->get(PaypalConstants::PAYMENT_INTENT, SharedPaypalConfig::PAYMENT_INTENT_CAPTURE));

        if ($intent === SharedPaypalConfig::PAYMENT_INTENT_AUTHORIZE) {
            return SharedPaypalConfig::PAYMENT_INTENT_AUTHORIZE;
        }

        return SharedPaypalConfig::PAYMENT_INTENT_CAPTURE;
    }

    /**
     * @api
     */
    public function getBrandName(): ?string
    {
        $brandName = trim((string)$this->get(PaypalConstants::BRAND_NAME, ''));

        return $brandName === '' ? null : $brandName;
    }

    /**
     * Specification:
     * - Hosts the buyer may be redirected to for approving a PayPal order.
     * - The approve link returned by PayPal is rejected when its host is not in this list.
     *
     * @api
     *
     * @return list<string>
     */
    public function getApproveUrlHosts(): array
    {
        return static::APPROVE_URL_HOSTS;
    }

    /**
     * Specification:
     * - Glossary key of the checkout error shown when the PayPal order cannot be created.
     *
     * @api
     */
    public function getCreateOrderErrorMessage(): string
    {
        return static::GLOSSARY_KEY_CREATE_ORDER_ERROR;
    }

    /**
     * Specification:
     * - Glossary key of the error shown when a PayPal Express order cannot be created or approved.
     *
     * @api
     */
    public function getExpressErrorMessage(): string
    {
        return static::GLOSSARY_KEY_EXPRESS_ERROR;
    }

    /**
     * Specification:
     * - Salutation set on customers and addresses taken from PayPal, which does not provide one.
     * - Must be a value of the `salutation` enum of `spy_customer` and `spy_sales_order_address`.
     *
     * @api
     */
    public function getExpressSalutation(): string
    {
        return static::DEFAULT_SALUTATION;
    }

    /**
     * Specification:
     * - Return URL used when `QuoteTransfer.payment.paypal.returnUrl` is not set (headless checkouts).
     *
     * @api
     */
    public function getDefaultReturnUrl(): ?string
    {
        $returnUrl = trim((string)$this->get(PaypalConstants::RETURN_URL, ''));

        return $returnUrl === '' ? null : $returnUrl;
    }

    /**
     * Specification:
     * - Cancel URL used when `QuoteTransfer.payment.paypal.cancelUrl` is not set (headless checkouts).
     *
     * @api
     */
    public function getDefaultCancelUrl(): ?string
    {
        $cancelUrl = trim((string)$this->get(PaypalConstants::CANCEL_URL, ''));

        return $cancelUrl === '' ? null : $cancelUrl;
    }

    /**
     * Specification:
     * - Key in `UpdateOrderPaymentRequest.dataPayload` that identifies a PayPal payment confirmation sent via
     *   `POST /order-payments`, e.g. `{"provider": "Paypal"}`.
     *
     * @api
     */
    public function getOrderPaymentProviderKey(): string
    {
        return static::ORDER_PAYMENT_PROVIDER_KEY;
    }

    /**
     * @api
     */
    public function getWebhookId(): string
    {
        return trim((string)$this->get(PaypalConstants::WEBHOOK_ID, ''));
    }

    /**
     * Specification:
     * - Webhook event types that trigger a payment synchronization. Other event types are stored as `ignored`.
     * - Subscribe the PayPal webhook to these events.
     *
     * @api
     *
     * @return list<string>
     */
    public function getHandledWebhookEventTypes(): array
    {
        return static::HANDLED_WEBHOOK_EVENT_TYPES;
    }

    /**
     * @api
     */
    public function getAccessTokenExpiryBufferSeconds(): int
    {
        return static::ACCESS_TOKEN_EXPIRY_BUFFER_SECONDS;
    }

    /**
     * Specification:
     * - Storage key of the cached OAuth access token. Unique per client id and API base URL.
     *
     * @api
     */
    public function getAccessTokenStorageKey(): string
    {
        return static::ACCESS_TOKEN_STORAGE_KEY_PREFIX . sha1($this->getClientId() . '|' . $this->getApiBaseUrl());
    }

    /**
     * Specification:
     * - Expense type that is sent to PayPal as `shipping`. Other expenses are sent as `handling`.
     *
     * @api
     */
    public function getShipmentExpenseType(): string
    {
        return static::SHIPMENT_EXPENSE_TYPE;
    }

    /**
     * @api
     */
    public function getNetPriceMode(): string
    {
        return static::PRICE_MODE_NET;
    }

    /**
     * Specification:
     * - Locale used when the create order request does not provide one. Format: `en-US`.
     *
     * @api
     */
    public function getDefaultLocale(): string
    {
        return static::DEFAULT_LOCALE;
    }

    /**
     * Specification:
     * - Enables sending line items to PayPal. When disabled only the order total is sent.
     *
     * @api
     */
    public function isItemDetailsEnabled(): bool
    {
        return true;
    }

    /**
     * @api
     */
    public function getItemNameMaxLength(): int
    {
        return static::ITEM_NAME_MAX_LENGTH;
    }

    /**
     * @api
     */
    public function getItemSkuMaxLength(): int
    {
        return static::ITEM_SKU_MAX_LENGTH;
    }

    /**
     * @api
     */
    public function getAddressLineMaxLength(): int
    {
        return static::ADDRESS_LINE_MAX_LENGTH;
    }

    /**
     * @api
     */
    public function getReferenceMaxLength(): int
    {
        return static::REFERENCE_MAX_LENGTH;
    }

    /**
     * @api
     *
     * @return list<string>
     */
    public function getSensitiveLogKeyParts(): array
    {
        return static::SENSITIVE_LOG_KEY_PARTS;
    }
}
