<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Api\Http;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalApiRequestTransfer;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use MihaiStana\Zed\Paypal\Business\Api\Auth\AccessTokenProviderInterface;
use MihaiStana\Zed\Paypal\Business\Api\Http\PaypalHttpClient;
use MihaiStana\Zed\Paypal\Business\Api\Logger\ApiLoggerInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Psr\Http\Message\RequestInterface;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Api
 * @group Http
 * @group PaypalHttpClientTest
 */
class PaypalHttpClientTest extends Unit
{
    /**
     * @var \ArrayObject<int, array<string, mixed>>
     */
    protected ArrayObject $history;

    public function testSendAddsAuthenticationIdempotencyHeadersAndJsonBody(): void
    {
        // Arrange
        $paypalHttpClient = $this->createPaypalHttpClient([new Response(201, [], '{"id":"ORDER-1","status":"PAYER_ACTION_REQUIRED"}')]);

        // Act
        $paypalApiResponseTransfer = $paypalHttpClient->send($this->createRequest()->setRequestId('create-order-abc'));

        // Assert
        $this->assertTrue($paypalApiResponseTransfer->getIsSuccessful());
        $this->assertSame('ORDER-1', $paypalApiResponseTransfer->getBody()['id']);

        $request = $this->getRecordedRequest(0);
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api-m.sandbox.paypal.com/v2/checkout/orders', (string)$request->getUri());
        $this->assertSame('Bearer TOKEN-1', $request->getHeaderLine('Authorization'));
        $this->assertSame('create-order-abc', $request->getHeaderLine('PayPal-Request-Id'));
        $this->assertSame('{"intent":"CAPTURE"}', (string)$request->getBody());
    }

    public function testSendRetriesOnceWithFreshTokenAfterUnauthorized(): void
    {
        // Arrange
        $accessTokenProviderMock = $this->createMock(AccessTokenProviderInterface::class);
        $accessTokenProviderMock->method('getAccessToken')->willReturnOnConsecutiveCalls('EXPIRED', 'FRESH');
        $accessTokenProviderMock->expects($this->once())->method('invalidateAccessToken');

        $paypalHttpClient = $this->createPaypalHttpClient(
            [new Response(401, [], '{"error":"invalid_token"}'), new Response(200, [], '{"id":"ORDER-1"}')],
            $accessTokenProviderMock,
        );

        // Act
        $paypalApiResponseTransfer = $paypalHttpClient->send($this->createRequest());

        // Assert
        $this->assertTrue($paypalApiResponseTransfer->getIsSuccessful());
        $this->assertCount(2, $this->history);
        $this->assertSame('Bearer FRESH', $this->getRecordedRequest(1)->getHeaderLine('Authorization'));
    }

    public function testSendMapsPaypalErrorDetails(): void
    {
        // Arrange
        $paypalHttpClient = $this->createPaypalHttpClient([new Response(422, ['PayPal-Debug-Id' => 'header-debug'], (string)json_encode([
            'name' => 'UNPROCESSABLE_ENTITY',
            'message' => 'The requested action could not be performed.',
            'debug_id' => 'f1a2b3',
            'details' => [['issue' => 'AMOUNT_MISMATCH', 'description' => 'Should equal item_total + tax_total.']],
        ]))]);

        // Act
        $paypalApiResponseTransfer = $paypalHttpClient->send($this->createRequest());

        // Assert
        $paypalApiErrorTransfer = $paypalApiResponseTransfer->getErrorOrFail();
        $this->assertFalse($paypalApiResponseTransfer->getIsSuccessful());
        $this->assertSame(422, $paypalApiErrorTransfer->getHttpStatusCode());
        $this->assertSame('UNPROCESSABLE_ENTITY', $paypalApiErrorTransfer->getName());
        $this->assertSame('f1a2b3', $paypalApiErrorTransfer->getDebugId());
        $this->assertSame(['AMOUNT_MISMATCH Should equal item_total + tax_total.'], $paypalApiErrorTransfer->getIssues());
    }

    public function testSendReturnsConnectionErrorInsteadOfThrowing(): void
    {
        // Arrange
        $paypalHttpClient = $this->createPaypalHttpClient([
            new ConnectException('Connection timed out', new Request('POST', 'https://api-m.sandbox.paypal.com/v2/checkout/orders')),
        ]);

        // Act
        $paypalApiResponseTransfer = $paypalHttpClient->send($this->createRequest());

        // Assert
        $this->assertFalse($paypalApiResponseTransfer->getIsSuccessful());
        $this->assertSame(PaypalHttpClient::ERROR_NAME_CONNECTION_ERROR, $paypalApiResponseTransfer->getErrorOrFail()->getName());
    }

    public function testSendReturnsAuthenticationFailureWithoutCallingApiWhenNoToken(): void
    {
        // Arrange
        $accessTokenProviderMock = $this->createMock(AccessTokenProviderInterface::class);
        $accessTokenProviderMock->method('getAccessToken')->willReturn(null);
        $paypalHttpClient = $this->createPaypalHttpClient([], $accessTokenProviderMock);

        // Act
        $paypalApiResponseTransfer = $paypalHttpClient->send($this->createRequest());

        // Assert
        $this->assertSame(PaypalHttpClient::ERROR_NAME_AUTHENTICATION_FAILURE, $paypalApiResponseTransfer->getErrorOrFail()->getName());
        $this->assertCount(0, $this->history);
    }

    protected function getRecordedRequest(int $index): RequestInterface
    {
        $request = $this->history[$index]['request'] ?? null;
        $this->assertInstanceOf(RequestInterface::class, $request);

        return $request;
    }

    /**
     * @param list<\Psr\Http\Message\ResponseInterface|\Throwable> $responses
     */
    protected function createPaypalHttpClient(array $responses, ?AccessTokenProviderInterface $accessTokenProvider = null): PaypalHttpClient
    {
        $handlerStack = HandlerStack::create(new MockHandler($responses));
        $this->history = new ArrayObject();
        $history = $this->history;
        $handlerStack->push(Middleware::history($history));

        if ($accessTokenProvider === null) {
            $accessTokenProvider = $this->createMock(AccessTokenProviderInterface::class);
            $accessTokenProvider->method('getAccessToken')->willReturn('TOKEN-1');
        }

        return new PaypalHttpClient(
            new Client(['handler' => $handlerStack]),
            $accessTokenProvider,
            $this->createMock(ApiLoggerInterface::class),
            new PaypalConfig(),
        );
    }

    protected function createRequest(): PaypalApiRequestTransfer
    {
        return (new PaypalApiRequestTransfer())
            ->setMethod('POST')
            ->setPath('/v2/checkout/orders')
            ->setBody(['intent' => 'CAPTURE']);
    }
}
