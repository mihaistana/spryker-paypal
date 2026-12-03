<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Mapper;

use Generated\Shared\Transfer\PaypalAddressTransfer;
use Generated\Shared\Transfer\PaypalApiResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;

class ResponseMapper implements ResponseMapperInterface
{
    /**
     * `payer-action` is returned when the order is created with `payment_source.paypal`; `approve` by the legacy flow.
     *
     * @var list<string>
     */
    protected const array APPROVE_LINK_RELATIONS = ['payer-action', 'approve'];

    public function mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
        PaypalApiResponseTransfer $paypalApiResponseTransfer,
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
    ): PaypalOrderResponseTransfer {
        $paypalOrderResponseTransfer
            ->setIsSuccessful((bool)$paypalApiResponseTransfer->getIsSuccessful())
            ->setError($paypalApiResponseTransfer->getError());

        if (!$paypalApiResponseTransfer->getIsSuccessful()) {
            return $paypalOrderResponseTransfer;
        }

        $body = $paypalApiResponseTransfer->getBody();

        // PATCH answers 204 without body.
        if ($body === []) {
            return $paypalOrderResponseTransfer;
        }

        $purchaseUnit = $body['purchase_units'][0] ?? [];
        $payments = $purchaseUnit['payments'] ?? [];
        $authorization = $payments['authorizations'][0] ?? [];
        $capture = $payments['captures'][0] ?? [];

        $paypalOrderResponseTransfer = $this->mapPayerAndShipping($body, $paypalOrderResponseTransfer);

        return $paypalOrderResponseTransfer
            ->setPaypalOrderId($this->findString($body, 'id'))
            ->setStatus($this->findString($body, 'status'))
            ->setCurrencyCode($this->findString($purchaseUnit['amount'] ?? [], 'currency_code'))
            ->setCustomId($this->findString($purchaseUnit, 'custom_id'))
            ->setApproveUrl($this->findApproveUrl($body))
            ->setPayerId($this->findString($body['payer'] ?? [], 'payer_id'))
            ->setAuthorizationId($this->findString($authorization, 'id'))
            ->setAuthorizationStatus($this->findString($authorization, 'status'))
            ->setCaptureId($this->findString($capture, 'id'))
            ->setCaptureStatus($this->findString($capture, 'status'));
    }

    public function mapPaypalApiResponseTransferToPaypalTransactionResponseTransfer(
        PaypalApiResponseTransfer $paypalApiResponseTransfer,
        PaypalTransactionResponseTransfer $paypalTransactionResponseTransfer,
    ): PaypalTransactionResponseTransfer {
        $paypalTransactionResponseTransfer
            ->setIsSuccessful((bool)$paypalApiResponseTransfer->getIsSuccessful())
            ->setError($paypalApiResponseTransfer->getError());

        if (!$paypalApiResponseTransfer->getIsSuccessful()) {
            return $paypalTransactionResponseTransfer;
        }

        $body = $paypalApiResponseTransfer->getBody();

        return $paypalTransactionResponseTransfer
            ->setId($this->findString($body, 'id') ?? $paypalTransactionResponseTransfer->getId())
            ->setStatus($this->findString($body, 'status') ?? $paypalTransactionResponseTransfer->getStatus());
    }

    /**
     * Orders created with `payment_source.paypal` report the buyer there; older orders only under `payer`.
     *
     * @param array<mixed> $body
     */
    protected function mapPayerAndShipping(array $body, PaypalOrderResponseTransfer $paypalOrderResponseTransfer): PaypalOrderResponseTransfer
    {
        $payer = is_array($body['payer'] ?? null) ? $body['payer'] : [];
        $paypalSource = is_array($body['payment_source']['paypal'] ?? null) ? $body['payment_source']['paypal'] : [];
        $shipping = is_array($body['purchase_units'][0]['shipping'] ?? null) ? $body['purchase_units'][0]['shipping'] : [];

        $paypalOrderResponseTransfer
            ->setPayerEmail($this->findString($paypalSource, 'email_address') ?? $this->findString($payer, 'email_address'))
            ->setPayerGivenName($this->findString($paypalSource['name'] ?? [], 'given_name') ?? $this->findString($payer['name'] ?? [], 'given_name'))
            ->setPayerSurname($this->findString($paypalSource['name'] ?? [], 'surname') ?? $this->findString($payer['name'] ?? [], 'surname'))
            // Only sent when the PayPal app asks buyers for a contact phone number.
            ->setPayerPhone(
                $this->findString($paypalSource['phone_number'] ?? [], 'national_number')
                ?? $this->findString($payer['phone']['phone_number'] ?? [], 'national_number'),
            )
            ->setShippingFullName($this->findString($shipping['name'] ?? [], 'full_name'));

        $address = $shipping['address'] ?? null;

        if (!is_array($address) || $this->findString($address, 'country_code') === null) {
            return $paypalOrderResponseTransfer;
        }

        return $paypalOrderResponseTransfer->setShippingAddress(
            (new PaypalAddressTransfer())
                ->setAddressLine1($this->findString($address, 'address_line_1'))
                ->setAddressLine2($this->findString($address, 'address_line_2'))
                ->setCity($this->findString($address, 'admin_area_2'))
                ->setRegion($this->findString($address, 'admin_area_1'))
                ->setPostalCode($this->findString($address, 'postal_code'))
                ->setCountryCode($this->findString($address, 'country_code')),
        );
    }

    /**
     * @param array<mixed> $body
     */
    protected function findApproveUrl(array $body): ?string
    {
        $links = is_array($body['links'] ?? null) ? $body['links'] : [];

        foreach (static::APPROVE_LINK_RELATIONS as $relation) {
            $href = $this->findLinkHref($links, $relation);

            if ($href !== null) {
                return $href;
            }
        }

        return null;
    }

    /**
     * @param array<mixed> $links
     */
    protected function findLinkHref(array $links, string $relation): ?string
    {
        foreach ($links as $link) {
            if (is_array($link) && ($link['rel'] ?? null) === $relation && is_string($link['href'] ?? null)) {
                return $link['href'];
            }
        }

        return null;
    }

    protected function findString(mixed $data, string $key): ?string
    {
        if (!is_array($data) || !isset($data[$key]) || !is_scalar($data[$key])) {
            return null;
        }

        return (string)$data[$key];
    }
}
