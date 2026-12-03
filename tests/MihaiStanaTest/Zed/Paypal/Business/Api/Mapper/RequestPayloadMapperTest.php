<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Api\Mapper;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalAddressTransfer;
use Generated\Shared\Transfer\PaypalCaptureRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderItemTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalRefundRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\AmountFormatter;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\RequestPayloadMapper;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Api
 * @group Mapper
 * @group RequestPayloadMapperTest
 */
class RequestPayloadMapperTest extends Unit
{
    protected RequestPayloadMapper $requestPayloadMapper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->requestPayloadMapper = new RequestPayloadMapper(new AmountFormatter());
    }

    public function testMapOrderRequestBuildsOrdersV2Payload(): void
    {
        // Arrange
        $paypalOrderRequestTransfer = (new PaypalOrderRequestTransfer())
            ->setIntent('CAPTURE')
            ->setReferenceId('DE--1')
            ->setInvoiceId('DE--1')
            ->setCustomId('DE--1')
            ->setCurrencyCode('EUR')
            ->setFractionDigits(2)
            ->setTotalAmount(2590)
            ->setItemTotal(2000)
            ->setShippingAmount(590)
            ->setItems(new ArrayObject([
                (new PaypalOrderItemTransfer())->setName('Chair')->setSku('SKU-1')->setQuantity(2)->setUnitAmount(1000)->setUnitTax(0),
            ]))
            ->setShippingFullName('Jane Doe')
            ->setShippingAddress((new PaypalAddressTransfer())->setAddressLine1('Main St 1')->setCity('Berlin')->setPostalCode('10115')->setCountryCode('DE'))
            ->setShippingPreference('SET_PROVIDED_ADDRESS')
            ->setLocale('de-DE')
            ->setReturnUrl('https://shop.local/paypal/return')
            ->setCancelUrl('https://shop.local/paypal/cancel')
            ->setUserAction('PAY_NOW');

        // Act
        $payload = $this->requestPayloadMapper->mapPaypalOrderRequestTransferToPayload($paypalOrderRequestTransfer, []);

        // Assert
        $purchaseUnit = $payload['purchase_units'][0];
        $this->assertSame('CAPTURE', $payload['intent']);
        $this->assertSame(['currency_code' => 'EUR', 'value' => '25.90'], array_diff_key($purchaseUnit['amount'], ['breakdown' => true]));
        $this->assertSame('20.00', $purchaseUnit['amount']['breakdown']['item_total']['value']);
        $this->assertSame('5.90', $purchaseUnit['amount']['breakdown']['shipping']['value']);
        $this->assertArrayNotHasKey('discount', $purchaseUnit['amount']['breakdown']);
        $this->assertArrayNotHasKey('tax_total', $purchaseUnit['amount']['breakdown']);
        $this->assertSame('2', $purchaseUnit['items'][0]['quantity']);
        $this->assertArrayNotHasKey('tax', $purchaseUnit['items'][0]);
        $this->assertSame('Jane Doe', $purchaseUnit['shipping']['name']['full_name']);
        $this->assertSame('Berlin', $purchaseUnit['shipping']['address']['admin_area_2']);
        $this->assertArrayNotHasKey('admin_area_1', $purchaseUnit['shipping']['address']);
        $this->assertSame('de-DE', $payload['payment_source']['paypal']['experience_context']['locale']);
        $this->assertArrayNotHasKey('brand_name', $payload['payment_source']['paypal']['experience_context']);
    }

    public function testMapOrderRequestWithoutItemsSendsTotalOnly(): void
    {
        // Arrange
        $paypalOrderRequestTransfer = (new PaypalOrderRequestTransfer())
            ->setIntent('AUTHORIZE')
            ->setCurrencyCode('JPY')
            ->setFractionDigits(0)
            ->setTotalAmount(1500);

        // Act
        $payload = $this->requestPayloadMapper->mapPaypalOrderRequestTransferToPayload($paypalOrderRequestTransfer, []);

        // Assert
        $this->assertSame(['currency_code' => 'JPY', 'value' => '1500'], $payload['purchase_units'][0]['amount']);
        $this->assertArrayNotHasKey('items', $payload['purchase_units'][0]);
        $this->assertArrayNotHasKey('shipping', $payload['purchase_units'][0]);
    }

    public function testMapOrderRequestAddsItemTaxWhenTaxTotalIsSet(): void
    {
        // Arrange
        $paypalOrderRequestTransfer = (new PaypalOrderRequestTransfer())
            ->setIntent('CAPTURE')
            ->setCurrencyCode('USD')
            ->setTotalAmount(1190)
            ->setItemTotal(1000)
            ->setTaxTotal(190)
            ->setItems(new ArrayObject([
                (new PaypalOrderItemTransfer())->setName('Lamp')->setQuantity(1)->setUnitAmount(1000)->setUnitTax(190),
            ]));

        // Act
        $payload = $this->requestPayloadMapper->mapPaypalOrderRequestTransferToPayload($paypalOrderRequestTransfer, []);

        // Assert
        $this->assertSame('1.90', $payload['purchase_units'][0]['amount']['breakdown']['tax_total']['value']);
        $this->assertSame('1.90', $payload['purchase_units'][0]['items'][0]['tax']['value']);
    }

    public function testMapPatchOperationsReplacesAmountItemsAndShippingAndAddsReferences(): void
    {
        // Arrange
        $paypalOrderRequestTransfer = (new PaypalOrderRequestTransfer())
            ->setIntent('CAPTURE')
            ->setReferenceId('DE--1')
            ->setInvoiceId('DE--1')
            ->setCustomId('DE--1')
            ->setCurrencyCode('EUR')
            ->setFractionDigits(2)
            ->setTotalAmount(2590)
            ->setItemTotal(2000)
            ->setShippingAmount(590)
            ->setItems(new ArrayObject([
                (new PaypalOrderItemTransfer())->setName('Chair')->setSku('SKU-1')->setQuantity(2)->setUnitAmount(1000)->setUnitTax(0),
            ]))
            ->setShippingFullName('Jane Doe')
            ->setShippingAddress((new PaypalAddressTransfer())->setAddressLine1('Main St 1')->setCity('Berlin')->setPostalCode('10115')->setCountryCode('DE'));

        // Act
        $operations = $this->requestPayloadMapper->mapPaypalOrderRequestTransferToPatchOperations($paypalOrderRequestTransfer, []);

        // Assert
        $paths = array_map(fn (array $operation): string => sprintf('%s %s', $operation['op'], $operation['path']), $operations);
        $this->assertSame([
            "replace /purchase_units/@reference_id=='default'/amount",
            "replace /purchase_units/@reference_id=='default'/items",
            "replace /purchase_units/@reference_id=='default'/shipping/address",
            "replace /purchase_units/@reference_id=='default'/shipping/name",
            "add /purchase_units/@reference_id=='default'/invoice_id",
            "add /purchase_units/@reference_id=='default'/custom_id",
        ], $paths);
        $this->assertSame('25.90', $operations[0]['value']['value']);
        $this->assertSame('5.90', $operations[0]['value']['breakdown']['shipping']['value']);
        $this->assertSame('DE--1', $operations[4]['value']);
    }

    public function testMapPatchOperationsWithoutItemsReplacesAmountOnly(): void
    {
        // Arrange
        $paypalOrderRequestTransfer = (new PaypalOrderRequestTransfer())
            ->setIntent('CAPTURE')
            ->setCurrencyCode('EUR')
            ->setFractionDigits(2)
            ->setTotalAmount(1000);

        // Act
        $operations = $this->requestPayloadMapper->mapPaypalOrderRequestTransferToPatchOperations($paypalOrderRequestTransfer, []);

        // Assert
        $this->assertCount(1, $operations);
        $this->assertSame(['currency_code' => 'EUR', 'value' => '10.00'], $operations[0]['value']);
    }

    public function testMapCaptureRequestDefaultsToFinalCaptureWithoutAmount(): void
    {
        // Act
        $payload = $this->requestPayloadMapper->mapPaypalCaptureRequestTransferToPayload(
            (new PaypalCaptureRequestTransfer())->setAuthorizationId('AUTH-1'),
            [],
        );

        // Assert
        $this->assertSame(['final_capture' => true], $payload);
    }

    public function testMapRefundRequestWithPartialAmount(): void
    {
        // Act
        $payload = $this->requestPayloadMapper->mapPaypalRefundRequestTransferToPayload(
            (new PaypalRefundRequestTransfer())
                ->setCaptureId('CAP-1')
                ->setAmount(500)
                ->setCurrencyCode('EUR')
                ->setFractionDigits(2)
                ->setInvoiceId('DE--1'),
            [],
        );

        // Assert
        $this->assertSame(['currency_code' => 'EUR', 'value' => '5.00'], $payload['amount']);
        $this->assertSame('DE--1', $payload['invoice_id']);
        $this->assertArrayNotHasKey('note_to_payer', $payload);
    }

    public function testMapWebhookVerificationEmbedsRawEventVerbatim(): void
    {
        // Arrange
        $rawEvent = '{"id":"WH-1","resource":{"links":[],"payee":{},"amount":{"value":"10.00"}},"summary":"Payment \u00e9 / ok"}';
        $paypalWebhookRequestTransfer = (new PaypalWebhookRequestTransfer())
            ->setRawBody($rawEvent . "\n")
            ->setAuthAlgo('SHA256withRSA')
            ->setCertUrl('https://api-m.paypal.com/v1/notifications/certs/CERT-1')
            ->setTransmissionId('TRANSMISSION-1')
            ->setTransmissionSig('c2ln')
            ->setTransmissionTime('2026-12-01T08:00:00Z');

        // Act
        $rawBody = $this->requestPayloadMapper->mapPaypalWebhookRequestTransferToVerificationRawBody($paypalWebhookRequestTransfer, 'WEBHOOK-1');

        // Assert
        $this->assertNotNull($rawBody);
        $this->assertStringEndsWith(sprintf(',"webhook_event":%s}', $rawEvent), $rawBody);
        $decoded = json_decode($rawBody, true);
        $this->assertSame('WEBHOOK-1', $decoded['webhook_id']);
        $this->assertSame('https://api-m.paypal.com/v1/notifications/certs/CERT-1', $decoded['cert_url']);
        $this->assertSame('WH-1', $decoded['webhook_event']['id']);
    }

    public function testMapWebhookVerificationRejectsNonObjectBodies(): void
    {
        // Arrange
        $paypalWebhookRequestTransfer = (new PaypalWebhookRequestTransfer())->setRawBody('["not","an","object"]');

        // Act & Assert
        $this->assertNull($this->requestPayloadMapper->mapPaypalWebhookRequestTransferToVerificationRawBody($paypalWebhookRequestTransfer, 'WEBHOOK-1'));
        $this->assertNull($this->requestPayloadMapper->mapPaypalWebhookRequestTransferToVerificationRawBody($paypalWebhookRequestTransfer->setRawBody('{"broken"'), 'WEBHOOK-1'));
    }
}
