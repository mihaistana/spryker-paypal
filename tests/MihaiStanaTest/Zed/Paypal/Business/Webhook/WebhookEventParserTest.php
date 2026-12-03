<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Webhook;

use Codeception\Test\Unit;
use MihaiStana\Zed\Paypal\Business\Webhook\WebhookEventParser;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Webhook
 * @group WebhookEventParserTest
 */
class WebhookEventParserTest extends Unit
{
    public function testParseTakesOrderIdFromCheckoutOrderResource(): void
    {
        // Arrange
        $rawBody = '{"id":"WH-1","event_type":"CHECKOUT.ORDER.APPROVED","resource_type":"checkout-order","resource":{"id":"ORDER-1"}}';

        // Act
        $paypalWebhookEventTransfer = (new WebhookEventParser())->parse($rawBody);

        // Assert
        $this->assertNotNull($paypalWebhookEventTransfer);
        $this->assertSame('WH-1', $paypalWebhookEventTransfer->getEventId());
        $this->assertSame('CHECKOUT.ORDER.APPROVED', $paypalWebhookEventTransfer->getEventType());
        $this->assertSame('ORDER-1', $paypalWebhookEventTransfer->getPaypalOrderId());
        $this->assertSame(PaypalConfig::WEBHOOK_STATUS_RECEIVED, $paypalWebhookEventTransfer->getStatus());
        $this->assertSame($rawBody, $paypalWebhookEventTransfer->getPayload());
    }

    public function testParseTakesOrderIdFromCaptureSupplementaryData(): void
    {
        // Arrange
        $rawBody = (string)json_encode([
            'id' => 'WH-2',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource_type' => 'capture',
            'resource' => [
                'id' => 'CAPTURE-1',
                'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-2']],
            ],
        ]);

        // Act
        $paypalWebhookEventTransfer = (new WebhookEventParser())->parse($rawBody);

        // Assert
        $this->assertNotNull($paypalWebhookEventTransfer);
        $this->assertSame('CAPTURE-1', $paypalWebhookEventTransfer->getResourceId());
        $this->assertSame('ORDER-2', $paypalWebhookEventTransfer->getPaypalOrderId());
    }

    /**
     * @dataProvider invalidBodyDataProvider
     */
    public function testParseReturnsNullForInvalidBodies(string $rawBody): void
    {
        $this->assertNull((new WebhookEventParser())->parse($rawBody));
    }

    /**
     * @return array<string, array{string}>
     */
    public function invalidBodyDataProvider(): array
    {
        return [
            'not json' => ['not json'],
            'json list' => ['[1,2]'],
            'missing id' => ['{"event_type":"CHECKOUT.ORDER.APPROVED"}'],
            'missing event type' => ['{"id":"WH-1"}'],
        ];
    }
}
