<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Api\Auth;

use ArrayObject;
use Codeception\Test\Unit;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use MihaiStana\Zed\Paypal\Business\Api\Auth\AccessTokenProvider;
use MihaiStana\Zed\Paypal\Business\Api\Logger\ApiLoggerInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Psr\Http\Message\RequestInterface;
use Spryker\Client\Storage\StorageClientInterface;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Api
 * @group Auth
 * @group AccessTokenProviderTest
 */
class AccessTokenProviderTest extends Unit
{
    protected const string STORAGE_KEY = 'paypal:access_token:test';

    /**
     * @var \ArrayObject<int, array<string, mixed>>
     */
    protected ArrayObject $history;

    public function testGetAccessTokenReturnsCachedTokenWithoutCallingPaypal(): void
    {
        // Arrange
        $storageClientMock = $this->createMock(StorageClientInterface::class);
        $storageClientMock->method('get')->with(static::STORAGE_KEY)->willReturn(['access_token' => 'CACHED']);

        // Act
        $accessToken = $this->createAccessTokenProvider([], $storageClientMock)->getAccessToken();

        // Assert
        $this->assertSame('CACHED', $accessToken);
        $this->assertCount(0, $this->history);
    }

    public function testGetAccessTokenRequestsAndCachesTokenWithExpiryBuffer(): void
    {
        // Arrange
        $storageClientMock = $this->createMock(StorageClientInterface::class);
        $storageClientMock->method('get')->willReturn(null);
        $storageClientMock->expects($this->once())
            ->method('set')
            ->with(static::STORAGE_KEY, '{"access_token":"NEW"}', 32400 - 300);

        $accessTokenProvider = $this->createAccessTokenProvider(
            [new Response(200, [], '{"access_token":"NEW","token_type":"Bearer","expires_in":32400}')],
            $storageClientMock,
        );

        // Act
        $accessToken = $accessTokenProvider->getAccessToken();

        // Assert
        $this->assertSame('NEW', $accessToken);
        $request = $this->getRecordedRequest(0);
        $this->assertSame('https://api-m.sandbox.paypal.com/v1/oauth2/token', (string)$request->getUri());
        $this->assertSame(sprintf('Basic %s', base64_encode('client-id:client-secret')), $request->getHeaderLine('Authorization'));
        $this->assertSame('grant_type=client_credentials', (string)$request->getBody());
    }

    public function testGetAccessTokenReturnsNullAndLogsWhenCredentialsAreRejected(): void
    {
        // Arrange
        $storageClientMock = $this->createMock(StorageClientInterface::class);
        $storageClientMock->method('get')->willReturn(null);
        $storageClientMock->expects($this->never())->method('set');

        $apiLoggerMock = $this->createMock(ApiLoggerInterface::class);
        $apiLoggerMock->expects($this->once())->method('logAuthenticationFailure')->with(401, 'Client Authentication failed');

        $accessTokenProvider = $this->createAccessTokenProvider(
            [new Response(401, [], '{"error":"invalid_client","error_description":"Client Authentication failed"}')],
            $storageClientMock,
            $apiLoggerMock,
        );

        // Act & Assert
        $this->assertNull($accessTokenProvider->getAccessToken());
    }

    protected function getRecordedRequest(int $index): RequestInterface
    {
        $request = $this->history[$index]['request'] ?? null;
        $this->assertInstanceOf(RequestInterface::class, $request);

        return $request;
    }

    /**
     * @param list<\Psr\Http\Message\ResponseInterface> $responses
     */
    protected function createAccessTokenProvider(
        array $responses,
        StorageClientInterface $storageClient,
        ?ApiLoggerInterface $apiLogger = null,
    ): AccessTokenProvider {
        $handlerStack = HandlerStack::create(new MockHandler($responses));
        $this->history = new ArrayObject();
        $history = $this->history;
        $handlerStack->push(Middleware::history($history));

        $paypalConfigMock = $this->getMockBuilder(PaypalConfig::class)
            ->onlyMethods(['getClientId', 'getClientSecret', 'getAccessTokenStorageKey'])
            ->getMock();
        $paypalConfigMock->method('getClientId')->willReturn('client-id');
        $paypalConfigMock->method('getClientSecret')->willReturn('client-secret');
        $paypalConfigMock->method('getAccessTokenStorageKey')->willReturn(static::STORAGE_KEY);

        return new AccessTokenProvider(
            new Client(['handler' => $handlerStack]),
            $storageClient,
            $apiLogger ?? $this->createMock(ApiLoggerInterface::class),
            $paypalConfigMock,
        );
    }
}
