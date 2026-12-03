<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api;

use Generated\Shared\Transfer\PaypalApiRequestTransfer;
use Generated\Shared\Transfer\PaypalCaptureRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderPatchRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalRefundRequestTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\PaypalVoidRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use MihaiStana\Zed\Paypal\Business\Api\Http\PaypalHttpClientInterface;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\RequestPayloadMapperInterface;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\ResponseMapperInterface;

class PaypalApi implements PaypalApiInterface
{
    protected const string METHOD_GET = 'GET';

    protected const string METHOD_POST = 'POST';

    protected const string METHOD_PATCH = 'PATCH';

    protected const string PATH_ORDERS = '/v2/checkout/orders';

    protected const string PATH_ORDER = '/v2/checkout/orders/%s';

    protected const string PATH_ORDER_AUTHORIZE = '/v2/checkout/orders/%s/authorize';

    protected const string PATH_ORDER_CAPTURE = '/v2/checkout/orders/%s/capture';

    protected const string PATH_AUTHORIZATION_CAPTURE = '/v2/payments/authorizations/%s/capture';

    protected const string PATH_AUTHORIZATION_VOID = '/v2/payments/authorizations/%s/void';

    protected const string PATH_CAPTURE_REFUND = '/v2/payments/captures/%s/refund';

    protected const string PATH_VERIFY_WEBHOOK_SIGNATURE = '/v1/notifications/verify-webhook-signature';

    protected const string VERIFICATION_STATUS_SUCCESS = 'SUCCESS';

    protected const string STATUS_VOIDED = 'VOIDED';

    public function __construct(
        protected PaypalHttpClientInterface $paypalHttpClient,
        protected RequestPayloadMapperInterface $requestPayloadMapper,
        protected ResponseMapperInterface $responseMapper,
    ) {
    }

    public function createOrder(PaypalOrderRequestTransfer $paypalOrderRequestTransfer): PaypalOrderResponseTransfer
    {
        $paypalApiRequestTransfer = (new PaypalApiRequestTransfer())
            ->setMethod(static::METHOD_POST)
            ->setPath(static::PATH_ORDERS)
            ->setRequestId($paypalOrderRequestTransfer->getRequestId())
            ->setBody($this->requestPayloadMapper->mapPaypalOrderRequestTransferToPayload($paypalOrderRequestTransfer, []));

        return $this->responseMapper->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $this->paypalHttpClient->send($paypalApiRequestTransfer),
            new PaypalOrderResponseTransfer(),
        );
    }

    public function getOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer
    {
        $paypalApiRequestTransfer = (new PaypalApiRequestTransfer())
            ->setMethod(static::METHOD_GET)
            ->setPath($this->buildPath(static::PATH_ORDER, $paypalOrderActionRequestTransfer->getPaypalOrderIdOrFail()));

        return $this->responseMapper->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $this->paypalHttpClient->send($paypalApiRequestTransfer),
            new PaypalOrderResponseTransfer(),
        );
    }

    public function patchOrder(PaypalOrderPatchRequestTransfer $paypalOrderPatchRequestTransfer): PaypalOrderResponseTransfer
    {
        $paypalOrderId = $paypalOrderPatchRequestTransfer->getPaypalOrderIdOrFail();
        $paypalApiRequestTransfer = (new PaypalApiRequestTransfer())
            ->setMethod(static::METHOD_PATCH)
            ->setPath($this->buildPath(static::PATH_ORDER, $paypalOrderId))
            ->setBody($this->requestPayloadMapper->mapPaypalOrderRequestTransferToPatchOperations($paypalOrderPatchRequestTransfer->getOrderOrFail(), []));

        return $this->responseMapper->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $this->paypalHttpClient->send($paypalApiRequestTransfer),
            (new PaypalOrderResponseTransfer())->setPaypalOrderId($paypalOrderId),
        );
    }

    public function authorizeOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer
    {
        return $this->executeOrderAction(static::PATH_ORDER_AUTHORIZE, $paypalOrderActionRequestTransfer);
    }

    public function captureOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer
    {
        return $this->executeOrderAction(static::PATH_ORDER_CAPTURE, $paypalOrderActionRequestTransfer);
    }

    public function captureAuthorization(PaypalCaptureRequestTransfer $paypalCaptureRequestTransfer): PaypalTransactionResponseTransfer
    {
        $paypalApiRequestTransfer = (new PaypalApiRequestTransfer())
            ->setMethod(static::METHOD_POST)
            ->setPath($this->buildPath(static::PATH_AUTHORIZATION_CAPTURE, $paypalCaptureRequestTransfer->getAuthorizationIdOrFail()))
            ->setRequestId($paypalCaptureRequestTransfer->getRequestId())
            ->setBody($this->requestPayloadMapper->mapPaypalCaptureRequestTransferToPayload($paypalCaptureRequestTransfer, []));

        return $this->responseMapper->mapPaypalApiResponseTransferToPaypalTransactionResponseTransfer(
            $this->paypalHttpClient->send($paypalApiRequestTransfer),
            new PaypalTransactionResponseTransfer(),
        );
    }

    public function voidAuthorization(PaypalVoidRequestTransfer $paypalVoidRequestTransfer): PaypalTransactionResponseTransfer
    {
        $authorizationId = $paypalVoidRequestTransfer->getAuthorizationIdOrFail();
        $paypalApiRequestTransfer = (new PaypalApiRequestTransfer())
            ->setMethod(static::METHOD_POST)
            ->setPath($this->buildPath(static::PATH_AUTHORIZATION_VOID, $authorizationId))
            ->setRequestId($paypalVoidRequestTransfer->getRequestId());

        // A void may be answered with 204 and an empty body; the defaults cover that case.
        return $this->responseMapper->mapPaypalApiResponseTransferToPaypalTransactionResponseTransfer(
            $this->paypalHttpClient->send($paypalApiRequestTransfer),
            (new PaypalTransactionResponseTransfer())->setId($authorizationId)->setStatus(static::STATUS_VOIDED),
        );
    }

    public function refundCapture(PaypalRefundRequestTransfer $paypalRefundRequestTransfer): PaypalTransactionResponseTransfer
    {
        $paypalApiRequestTransfer = (new PaypalApiRequestTransfer())
            ->setMethod(static::METHOD_POST)
            ->setPath($this->buildPath(static::PATH_CAPTURE_REFUND, $paypalRefundRequestTransfer->getCaptureIdOrFail()))
            ->setRequestId($paypalRefundRequestTransfer->getRequestId())
            ->setBody($this->requestPayloadMapper->mapPaypalRefundRequestTransferToPayload($paypalRefundRequestTransfer, []));

        return $this->responseMapper->mapPaypalApiResponseTransferToPaypalTransactionResponseTransfer(
            $this->paypalHttpClient->send($paypalApiRequestTransfer),
            new PaypalTransactionResponseTransfer(),
        );
    }

    public function verifyWebhookSignature(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer, string $webhookId): bool
    {
        $rawBody = $this->requestPayloadMapper->mapPaypalWebhookRequestTransferToVerificationRawBody($paypalWebhookRequestTransfer, $webhookId);

        if ($rawBody === null) {
            return false;
        }

        $paypalApiResponseTransfer = $this->paypalHttpClient->send(
            (new PaypalApiRequestTransfer())
                ->setMethod(static::METHOD_POST)
                ->setPath(static::PATH_VERIFY_WEBHOOK_SIGNATURE)
                ->setRawBody($rawBody),
        );

        return $paypalApiResponseTransfer->getIsSuccessful()
            && ($paypalApiResponseTransfer->getBody()['verification_status'] ?? null) === static::VERIFICATION_STATUS_SUCCESS;
    }

    protected function executeOrderAction(string $pathPattern, PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer
    {
        $paypalApiRequestTransfer = (new PaypalApiRequestTransfer())
            ->setMethod(static::METHOD_POST)
            ->setPath($this->buildPath($pathPattern, $paypalOrderActionRequestTransfer->getPaypalOrderIdOrFail()))
            ->setRequestId($paypalOrderActionRequestTransfer->getRequestId());

        return $this->responseMapper->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $this->paypalHttpClient->send($paypalApiRequestTransfer),
            new PaypalOrderResponseTransfer(),
        );
    }

    protected function buildPath(string $pathPattern, string $resourceId): string
    {
        return sprintf($pathPattern, rawurlencode($resourceId));
    }
}
