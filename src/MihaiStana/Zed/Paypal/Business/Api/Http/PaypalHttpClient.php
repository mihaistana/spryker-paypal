<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Http;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalApiRequestTransfer;
use Generated\Shared\Transfer\PaypalApiResponseTransfer;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use MihaiStana\Zed\Paypal\Business\Api\Auth\AccessTokenProviderInterface;
use MihaiStana\Zed\Paypal\Business\Api\Logger\ApiLoggerInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Psr\Http\Message\ResponseInterface;

class PaypalHttpClient implements PaypalHttpClientInterface
{
    public const string ERROR_NAME_AUTHENTICATION_FAILURE = 'AUTHENTICATION_FAILURE';

    public const string ERROR_NAME_CONNECTION_ERROR = 'CONNECTION_ERROR';

    protected const string HEADER_DEBUG_ID = 'PayPal-Debug-Id';

    protected const string HEADER_REQUEST_ID = 'PayPal-Request-Id';

    protected const int HTTP_STATUS_UNAUTHORIZED = 401;

    public function __construct(
        protected ClientInterface $httpClient,
        protected AccessTokenProviderInterface $accessTokenProvider,
        protected ApiLoggerInterface $apiLogger,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function send(PaypalApiRequestTransfer $paypalApiRequestTransfer): PaypalApiResponseTransfer
    {
        $paypalApiResponseTransfer = $this->sendAuthenticated($paypalApiRequestTransfer);

        if ($paypalApiResponseTransfer->getHttpStatusCode() !== static::HTTP_STATUS_UNAUTHORIZED) {
            return $paypalApiResponseTransfer;
        }

        $this->accessTokenProvider->invalidateAccessToken();

        return $this->sendAuthenticated($paypalApiRequestTransfer);
    }

    protected function sendAuthenticated(PaypalApiRequestTransfer $paypalApiRequestTransfer): PaypalApiResponseTransfer
    {
        $accessToken = $this->accessTokenProvider->getAccessToken();

        if ($accessToken === null) {
            return $this->createErrorResponse(
                static::ERROR_NAME_AUTHENTICATION_FAILURE,
                'Could not obtain a PayPal access token. Check the client id, secret and environment.',
            );
        }

        $startedAt = microtime(true);

        try {
            $response = $this->httpClient->request(
                $paypalApiRequestTransfer->getMethodOrFail(),
                $this->paypalConfig->getApiBaseUrl() . $paypalApiRequestTransfer->getPathOrFail(),
                $this->buildRequestOptions($paypalApiRequestTransfer, $accessToken),
            );
        } catch (GuzzleException $exception) {
            $paypalApiResponseTransfer = $this->createErrorResponse(static::ERROR_NAME_CONNECTION_ERROR, $exception->getMessage());
            $this->apiLogger->logApiCall($paypalApiRequestTransfer, $paypalApiResponseTransfer, $this->getDurationMs($startedAt));

            return $paypalApiResponseTransfer;
        }

        $paypalApiResponseTransfer = $this->mapResponse($response);
        $this->apiLogger->logApiCall($paypalApiRequestTransfer, $paypalApiResponseTransfer, $this->getDurationMs($startedAt));

        return $paypalApiResponseTransfer;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildRequestOptions(PaypalApiRequestTransfer $paypalApiRequestTransfer, string $accessToken): array
    {
        $headers = [
            'Authorization' => sprintf('Bearer %s', $accessToken),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Prefer' => 'return=representation',
        ];

        if ($paypalApiRequestTransfer->getRequestId() !== null) {
            $headers[static::HEADER_REQUEST_ID] = $paypalApiRequestTransfer->getRequestId();
        }

        $requestOptions = [
            RequestOptions::HEADERS => $headers,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => $this->paypalConfig->getApiTimeout(),
            RequestOptions::CONNECT_TIMEOUT => $this->paypalConfig->getConnectTimeout(),
        ];

        if ($paypalApiRequestTransfer->getRawBody() !== null) {
            $requestOptions[RequestOptions::BODY] = $paypalApiRequestTransfer->getRawBody();

            return $requestOptions;
        }

        if ($paypalApiRequestTransfer->getBody() !== []) {
            $requestOptions[RequestOptions::BODY] = (string)json_encode($paypalApiRequestTransfer->getBody(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return $requestOptions;
    }

    protected function mapResponse(ResponseInterface $response): PaypalApiResponseTransfer
    {
        $body = json_decode((string)$response->getBody(), true);
        $body = is_array($body) ? $body : [];
        $httpStatusCode = $response->getStatusCode();

        $paypalApiResponseTransfer = (new PaypalApiResponseTransfer())
            ->setHttpStatusCode($httpStatusCode)
            ->setBody($body)
            ->setIsSuccessful($httpStatusCode >= 200 && $httpStatusCode < 300);

        if ($paypalApiResponseTransfer->getIsSuccessful()) {
            return $paypalApiResponseTransfer;
        }

        return $paypalApiResponseTransfer->setError(
            $this->mapError($body, $httpStatusCode, $response->getHeaderLine(static::HEADER_DEBUG_ID)),
        );
    }

    /**
     * Maps both REST errors (`name`, `message`, `details`) and OAuth errors (`error`, `error_description`).
     *
     * @param array<mixed> $body
     */
    protected function mapError(array $body, int $httpStatusCode, string $debugIdHeader): PaypalApiErrorTransfer
    {
        $paypalApiErrorTransfer = (new PaypalApiErrorTransfer())
            ->setHttpStatusCode($httpStatusCode)
            ->setName((string)($body['name'] ?? $body['error'] ?? sprintf('HTTP_%d', $httpStatusCode)))
            ->setMessage((string)($body['message'] ?? $body['error_description'] ?? ''))
            ->setDebugId((string)($body['debug_id'] ?? $debugIdHeader));

        $details = is_array($body['details'] ?? null) ? $body['details'] : [];

        foreach ($details as $detail) {
            if (!is_array($detail) || !isset($detail['issue'])) {
                continue;
            }

            $paypalApiErrorTransfer->addIssue(trim(sprintf('%s %s', $detail['issue'], $detail['description'] ?? '')));
        }

        return $paypalApiErrorTransfer;
    }

    protected function createErrorResponse(string $name, string $message): PaypalApiResponseTransfer
    {
        return (new PaypalApiResponseTransfer())
            ->setIsSuccessful(false)
            ->setHttpStatusCode(0)
            ->setError((new PaypalApiErrorTransfer())->setHttpStatusCode(0)->setName($name)->setMessage($message));
    }

    protected function getDurationMs(float $startedAt): float
    {
        return (microtime(true) - $startedAt) * 1000;
    }
}
