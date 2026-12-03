<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Auth;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use MihaiStana\Zed\Paypal\Business\Api\Logger\ApiLoggerInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Spryker\Client\Storage\StorageClientInterface;

class AccessTokenProvider implements AccessTokenProviderInterface
{
    protected const string OAUTH_TOKEN_PATH = '/v1/oauth2/token';

    protected const string GRANT_TYPE_CLIENT_CREDENTIALS = 'client_credentials';

    protected const string KEY_ACCESS_TOKEN = 'access_token';

    protected const string KEY_EXPIRES_IN = 'expires_in';

    protected const string KEY_ERROR_DESCRIPTION = 'error_description';

    protected const int MINIMUM_TTL_SECONDS = 60;

    public function __construct(
        protected ClientInterface $httpClient,
        protected StorageClientInterface $storageClient,
        protected ApiLoggerInterface $apiLogger,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function getAccessToken(): ?string
    {
        $cachedAccessToken = $this->storageClient->get($this->paypalConfig->getAccessTokenStorageKey());

        if (is_array($cachedAccessToken) && is_string($cachedAccessToken[static::KEY_ACCESS_TOKEN] ?? null)) {
            return $cachedAccessToken[static::KEY_ACCESS_TOKEN];
        }

        return $this->requestAccessToken();
    }

    public function invalidateAccessToken(): void
    {
        $this->storageClient->delete($this->paypalConfig->getAccessTokenStorageKey());
    }

    protected function requestAccessToken(): ?string
    {
        try {
            $response = $this->httpClient->request('POST', $this->paypalConfig->getApiBaseUrl() . static::OAUTH_TOKEN_PATH, [
                RequestOptions::AUTH => [$this->paypalConfig->getClientId(), $this->paypalConfig->getClientSecret()],
                RequestOptions::FORM_PARAMS => ['grant_type' => static::GRANT_TYPE_CLIENT_CREDENTIALS],
                RequestOptions::HEADERS => ['Accept' => 'application/json'],
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $exception) {
            $this->apiLogger->logAuthenticationFailure(0, $exception->getMessage());

            return null;
        }

        $body = json_decode((string)$response->getBody(), true);
        $body = is_array($body) ? $body : [];

        if ($response->getStatusCode() !== 200 || !isset($body[static::KEY_ACCESS_TOKEN])) {
            $this->apiLogger->logAuthenticationFailure(
                $response->getStatusCode(),
                (string)($body[static::KEY_ERROR_DESCRIPTION] ?? $response->getReasonPhrase()),
            );

            return null;
        }

        $accessToken = (string)$body[static::KEY_ACCESS_TOKEN];
        $this->cacheAccessToken($accessToken, (int)($body[static::KEY_EXPIRES_IN] ?? 0));

        return $accessToken;
    }

    protected function cacheAccessToken(string $accessToken, int $expiresIn): void
    {
        $ttl = $expiresIn - $this->paypalConfig->getAccessTokenExpiryBufferSeconds();

        if ($ttl < static::MINIMUM_TTL_SECONDS) {
            return;
        }

        $this->storageClient->set(
            $this->paypalConfig->getAccessTokenStorageKey(),
            (string)json_encode([static::KEY_ACCESS_TOKEN => $accessToken]),
            $ttl,
        );
    }
}
