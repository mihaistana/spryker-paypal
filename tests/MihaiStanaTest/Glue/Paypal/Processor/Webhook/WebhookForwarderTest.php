<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Glue\Paypal\Processor\Webhook;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\GlueRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Glue\Paypal\Processor\Webhook\WebhookForwarder;
use RuntimeException;

/**
 * @group MihaiStanaTest
 * @group Glue
 * @group Paypal
 * @group Processor
 * @group Webhook
 * @group WebhookForwarderTest
 */
class WebhookForwarderTest extends Unit
{
    public function testForwardWebhookPassesRawBodyAndTransmissionHeaders(): void
    {
        // Arrange
        $paypalClientMock = $this->createMock(PaypalClientInterface::class);
        $paypalClientMock->expects($this->once())
            ->method('processWebhook')
            ->with($this->callback(fn (PaypalWebhookRequestTransfer $request): bool => $request->getRawBody() === '{"id":"WH-1"}'
                && $request->getAuthAlgo() === 'SHA256withRSA'
                && $request->getCertUrl() === 'https://api-m.paypal.com/v1/notifications/certs/CERT-1'
                && $request->getTransmissionId() === 'TRANSMISSION-1'
                && $request->getTransmissionSig() === 'c2ln'
                && $request->getTransmissionTime() === '2026-12-01T08:00:00Z'))
            ->willReturn((new PaypalWebhookResponseTransfer())->setStatus('processed'));

        // Act
        $glueResponseTransfer = (new WebhookForwarder($paypalClientMock))->forwardWebhook($this->createRequest());

        // Assert
        $this->assertSame(200, $glueResponseTransfer->getHttpStatus());
        $this->assertSame('{"status":"processed"}', $glueResponseTransfer->getContent());
    }

    public function testForwardWebhookAnswers200WhenZedFails(): void
    {
        // Arrange
        $paypalClientMock = $this->createMock(PaypalClientInterface::class);
        $paypalClientMock->method('processWebhook')->willThrowException(new RuntimeException('Gateway down'));

        // Act
        $glueResponseTransfer = (new WebhookForwarder($paypalClientMock))->forwardWebhook($this->createRequest());

        // Assert
        $this->assertSame(200, $glueResponseTransfer->getHttpStatus());
        $this->assertSame('{"status":"error"}', $glueResponseTransfer->getContent());
    }

    protected function createRequest(): GlueRequestTransfer
    {
        return (new GlueRequestTransfer())
            ->setContent('{"id":"WH-1"}')
            ->setMeta([
                'content-type' => ['application/json'],
                'paypal-auth-algo' => ['SHA256withRSA'],
                'paypal-cert-url' => ['https://api-m.paypal.com/v1/notifications/certs/CERT-1'],
                'paypal-transmission-id' => ['TRANSMISSION-1'],
                'paypal-transmission-sig' => ['c2ln'],
                'paypal-transmission-time' => ['2026-12-01T08:00:00Z'],
            ]);
    }
}
