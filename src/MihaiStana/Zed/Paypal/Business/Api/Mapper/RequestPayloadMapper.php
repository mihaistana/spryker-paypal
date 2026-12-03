<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Mapper;

use Generated\Shared\Transfer\PaypalAddressTransfer;
use Generated\Shared\Transfer\PaypalCaptureRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderItemTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalRefundRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;

/**
 * Builds Orders v2 and Payments v2 request bodies.
 *
 * @link https://developer.paypal.com/docs/api/orders/v2/#orders_create
 * @link https://developer.paypal.com/docs/api/payments/v2/
 */
class RequestPayloadMapper implements RequestPayloadMapperInterface
{
    protected const string ITEM_CATEGORY_PHYSICAL_GOODS = 'PHYSICAL_GOODS';

    /**
     * Orders created without `reference_id` (express) get PayPal's default reference.
     */
    protected const string PATCH_PATH_PURCHASE_UNIT = "/purchase_units/@reference_id=='default'";

    protected const string PATCH_OPERATION_ADD = 'add';

    protected const string PATCH_OPERATION_REPLACE = 'replace';

    public function __construct(protected AmountFormatterInterface $amountFormatter)
    {
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function mapPaypalOrderRequestTransferToPayload(PaypalOrderRequestTransfer $paypalOrderRequestTransfer, array $payload): array
    {
        $payload['intent'] = $paypalOrderRequestTransfer->getIntentOrFail();
        $payload['purchase_units'] = [$this->mapPurchaseUnit($paypalOrderRequestTransfer)];
        $payload['payment_source'] = [
            'paypal' => [
                'experience_context' => $this->mapExperienceContext($paypalOrderRequestTransfer),
            ],
        ];

        return $payload;
    }

    /**
     * @param list<array<string, mixed>> $operations
     *
     * @return list<array<string, mixed>>
     */
    public function mapPaypalOrderRequestTransferToPatchOperations(PaypalOrderRequestTransfer $paypalOrderRequestTransfer, array $operations): array
    {
        $purchaseUnit = $this->mapPurchaseUnit($paypalOrderRequestTransfer);

        $operations[] = $this->createPatchOperation(static::PATCH_OPERATION_REPLACE, 'amount', $purchaseUnit['amount']);

        if (isset($purchaseUnit['items'])) {
            $operations[] = $this->createPatchOperation(static::PATCH_OPERATION_REPLACE, 'items', $purchaseUnit['items']);
        }

        if (isset($purchaseUnit['shipping']['address'])) {
            $operations[] = $this->createPatchOperation(static::PATCH_OPERATION_REPLACE, 'shipping/address', $purchaseUnit['shipping']['address']);
        }

        if (isset($purchaseUnit['shipping']['name'])) {
            $operations[] = $this->createPatchOperation(static::PATCH_OPERATION_REPLACE, 'shipping/name', $purchaseUnit['shipping']['name']);
        }

        foreach (['invoice_id', 'custom_id'] as $field) {
            if (isset($purchaseUnit[$field])) {
                $operations[] = $this->createPatchOperation(static::PATCH_OPERATION_ADD, $field, $purchaseUnit[$field]);
            }
        }

        return $operations;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function mapPaypalCaptureRequestTransferToPayload(PaypalCaptureRequestTransfer $paypalCaptureRequestTransfer, array $payload): array
    {
        $payload['final_capture'] = $paypalCaptureRequestTransfer->getIsFinalCapture() ?? true;

        if ($paypalCaptureRequestTransfer->getAmount() !== null) {
            $payload['amount'] = $this->mapMoney(
                $paypalCaptureRequestTransfer->getAmountOrFail(),
                $paypalCaptureRequestTransfer->getCurrencyCodeOrFail(),
                $paypalCaptureRequestTransfer->getFractionDigits(),
            );
        }

        if ($paypalCaptureRequestTransfer->getInvoiceId() !== null) {
            $payload['invoice_id'] = $paypalCaptureRequestTransfer->getInvoiceId();
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function mapPaypalRefundRequestTransferToPayload(PaypalRefundRequestTransfer $paypalRefundRequestTransfer, array $payload): array
    {
        if ($paypalRefundRequestTransfer->getAmount() !== null) {
            $payload['amount'] = $this->mapMoney(
                $paypalRefundRequestTransfer->getAmountOrFail(),
                $paypalRefundRequestTransfer->getCurrencyCodeOrFail(),
                $paypalRefundRequestTransfer->getFractionDigits(),
            );
        }

        if ($paypalRefundRequestTransfer->getInvoiceId() !== null) {
            $payload['invoice_id'] = $paypalRefundRequestTransfer->getInvoiceId();
        }

        if ($paypalRefundRequestTransfer->getNoteToPayer() !== null) {
            $payload['note_to_payer'] = $paypalRefundRequestTransfer->getNoteToPayer();
        }

        return $payload;
    }

    public function mapPaypalWebhookRequestTransferToVerificationRawBody(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer, string $webhookId): ?string
    {
        $rawEvent = trim((string)$paypalWebhookRequestTransfer->getRawBody());

        if (!str_starts_with($rawEvent, '{') || !is_array(json_decode($rawEvent, true))) {
            return null;
        }

        $fields = (string)json_encode([
            'auth_algo' => (string)$paypalWebhookRequestTransfer->getAuthAlgo(),
            'cert_url' => (string)$paypalWebhookRequestTransfer->getCertUrl(),
            'transmission_id' => (string)$paypalWebhookRequestTransfer->getTransmissionId(),
            'transmission_sig' => (string)$paypalWebhookRequestTransfer->getTransmissionSig(),
            'transmission_time' => (string)$paypalWebhookRequestTransfer->getTransmissionTime(),
            'webhook_id' => $webhookId,
        ], JSON_UNESCAPED_SLASHES);

        return sprintf('%s,"webhook_event":%s}', substr($fields, 0, -1), $rawEvent);
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapPurchaseUnit(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): array
    {
        $currencyCode = $paypalOrderRequestTransfer->getCurrencyCodeOrFail();
        $fractionDigits = $paypalOrderRequestTransfer->getFractionDigits();

        $purchaseUnit = array_filter([
            'reference_id' => $paypalOrderRequestTransfer->getReferenceId(),
            'invoice_id' => $paypalOrderRequestTransfer->getInvoiceId(),
            'custom_id' => $paypalOrderRequestTransfer->getCustomId(),
        ], fn (?string $value): bool => $value !== null && $value !== '');

        $purchaseUnit['amount'] = $this->mapMoney($paypalOrderRequestTransfer->getTotalAmountOrFail(), $currencyCode, $fractionDigits);

        if ($paypalOrderRequestTransfer->getItems()->count() > 0) {
            $purchaseUnit['amount']['breakdown'] = $this->mapBreakdown($paypalOrderRequestTransfer);
            $purchaseUnit['items'] = $this->mapItems($paypalOrderRequestTransfer);
        }

        if ($paypalOrderRequestTransfer->getShippingAddress() !== null) {
            $purchaseUnit['shipping'] = $this->mapShipping($paypalOrderRequestTransfer);
        }

        return $purchaseUnit;
    }

    /**
     * Amount fields that are zero are omitted, as PayPal accepts a partial breakdown.
     *
     * @return array<string, array<string, string>>
     */
    protected function mapBreakdown(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): array
    {
        $currencyCode = $paypalOrderRequestTransfer->getCurrencyCodeOrFail();
        $fractionDigits = $paypalOrderRequestTransfer->getFractionDigits();

        $amounts = [
            'item_total' => (int)$paypalOrderRequestTransfer->getItemTotal(),
            'tax_total' => (int)$paypalOrderRequestTransfer->getTaxTotal(),
            'shipping' => (int)$paypalOrderRequestTransfer->getShippingAmount(),
            'handling' => (int)$paypalOrderRequestTransfer->getHandlingAmount(),
            'discount' => (int)$paypalOrderRequestTransfer->getDiscountAmount(),
        ];

        $breakdown = ['item_total' => $this->mapMoney($amounts['item_total'], $currencyCode, $fractionDigits)];

        foreach ($amounts as $field => $amount) {
            if ($field === 'item_total' || $amount === 0) {
                continue;
            }

            $breakdown[$field] = $this->mapMoney($amount, $currencyCode, $fractionDigits);
        }

        return $breakdown;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function mapItems(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): array
    {
        $items = [];

        foreach ($paypalOrderRequestTransfer->getItems() as $paypalOrderItemTransfer) {
            $items[] = $this->mapItem(
                $paypalOrderItemTransfer,
                $paypalOrderRequestTransfer->getCurrencyCodeOrFail(),
                $paypalOrderRequestTransfer->getFractionDigits(),
                (int)$paypalOrderRequestTransfer->getTaxTotal() > 0,
            );
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapItem(
        PaypalOrderItemTransfer $paypalOrderItemTransfer,
        string $currencyCode,
        ?int $fractionDigits,
        bool $includeTax,
    ): array {
        $item = [
            'name' => $paypalOrderItemTransfer->getNameOrFail(),
            'quantity' => (string)$paypalOrderItemTransfer->getQuantityOrFail(),
            'unit_amount' => $this->mapMoney($paypalOrderItemTransfer->getUnitAmountOrFail(), $currencyCode, $fractionDigits),
            'category' => static::ITEM_CATEGORY_PHYSICAL_GOODS,
        ];

        if ($paypalOrderItemTransfer->getSku() !== null) {
            $item['sku'] = $paypalOrderItemTransfer->getSku();
        }

        if ($includeTax) {
            $item['tax'] = $this->mapMoney((int)$paypalOrderItemTransfer->getUnitTax(), $currencyCode, $fractionDigits);
        }

        return $item;
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapShipping(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): array
    {
        $shipping = [
            'address' => $this->mapAddress($paypalOrderRequestTransfer->getShippingAddressOrFail()),
        ];

        if ($paypalOrderRequestTransfer->getShippingFullName() !== null) {
            $shipping['name'] = ['full_name' => $paypalOrderRequestTransfer->getShippingFullName()];
        }

        return $shipping;
    }

    /**
     * @return array<string, string>
     */
    protected function mapAddress(PaypalAddressTransfer $paypalAddressTransfer): array
    {
        return array_filter([
            'address_line_1' => $paypalAddressTransfer->getAddressLine1(),
            'address_line_2' => $paypalAddressTransfer->getAddressLine2(),
            'admin_area_2' => $paypalAddressTransfer->getCity(),
            'admin_area_1' => $paypalAddressTransfer->getRegion(),
            'postal_code' => $paypalAddressTransfer->getPostalCode(),
            'country_code' => $paypalAddressTransfer->getCountryCode(),
        ], fn (?string $value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, string>
     */
    protected function mapExperienceContext(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): array
    {
        return array_filter([
            'brand_name' => $paypalOrderRequestTransfer->getBrandName(),
            'locale' => $paypalOrderRequestTransfer->getLocale(),
            'shipping_preference' => $paypalOrderRequestTransfer->getShippingPreference(),
            'user_action' => $paypalOrderRequestTransfer->getUserAction(),
            'return_url' => $paypalOrderRequestTransfer->getReturnUrl(),
            'cancel_url' => $paypalOrderRequestTransfer->getCancelUrl(),
        ], fn (?string $value): bool => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function createPatchOperation(string $operation, string $field, mixed $value): array
    {
        return [
            'op' => $operation,
            'path' => sprintf('%s/%s', static::PATCH_PATH_PURCHASE_UNIT, $field),
            'value' => $value,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function mapMoney(int $amount, string $currencyCode, ?int $fractionDigits): array
    {
        return [
            'currency_code' => $currencyCode,
            'value' => $this->amountFormatter->format($amount, $fractionDigits),
        ];
    }
}
