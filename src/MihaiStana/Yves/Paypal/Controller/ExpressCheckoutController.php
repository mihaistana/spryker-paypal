<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Controller;

use Spryker\Yves\Kernel\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JSON endpoints of the PayPal Express buttons. Both require `Content-Type: application/json`: browsers send it
 * cross-site only after a CORS preflight, which Yves does not answer, so the endpoints are not reachable by CSRF.
 *
 * @method \MihaiStana\Client\Paypal\PaypalClientInterface getClient()
 * @method \MihaiStana\Yves\Paypal\PaypalFactory getFactory()
 * @method \MihaiStana\Yves\Paypal\PaypalConfig getConfig()
 */
class ExpressCheckoutController extends AbstractController
{
    protected const string CONTENT_TYPE_JSON = 'application/json';

    protected const string PARAMETER_ORDER_ID = 'orderId';

    protected const string RESPONSE_KEY_ID = 'id';

    protected const string RESPONSE_KEY_REDIRECT_URL = 'redirectUrl';

    public function createOrderAction(Request $request): JsonResponse
    {
        if (!$this->isJsonRequest($request)) {
            return new JsonResponse(null, Response::HTTP_UNSUPPORTED_MEDIA_TYPE);
        }

        $paypalOrderResponseTransfer = $this->getFactory()->createExpressCheckoutProcessor()->createOrder();

        if (!$paypalOrderResponseTransfer->getIsSuccessful()) {
            return $this->createFailureResponse();
        }

        return new JsonResponse([static::RESPONSE_KEY_ID => $paypalOrderResponseTransfer->getPaypalOrderId()]);
    }

    public function approveAction(Request $request): JsonResponse
    {
        if (!$this->isJsonRequest($request)) {
            return new JsonResponse(null, Response::HTTP_UNSUPPORTED_MEDIA_TYPE);
        }

        $payload = json_decode($request->getContent(), true);
        $paypalOrderId = is_array($payload) && is_string($payload[static::PARAMETER_ORDER_ID] ?? null) ? $payload[static::PARAMETER_ORDER_ID] : '';

        if ($paypalOrderId === '') {
            return $this->createFailureResponse();
        }

        $paypalExpressApprovalResponseTransfer = $this->getFactory()->createExpressCheckoutProcessor()->approveOrder($paypalOrderId);

        if (!$paypalExpressApprovalResponseTransfer->getIsSuccessful()) {
            return $this->createFailureResponse();
        }

        return new JsonResponse([
            static::RESPONSE_KEY_REDIRECT_URL => $this->getRouter()->generate($this->getFactory()->getConfig()->getCheckoutShipmentRouteName()),
        ]);
    }

    protected function isJsonRequest(Request $request): bool
    {
        return str_starts_with((string)$request->headers->get('Content-Type'), static::CONTENT_TYPE_JSON);
    }

    protected function createFailureResponse(): JsonResponse
    {
        $config = $this->getFactory()->getConfig();
        $this->addErrorMessage($config->getExpressFailedMessage());

        return new JsonResponse(
            [static::RESPONSE_KEY_REDIRECT_URL => $this->getRouter()->generate($config->getCartRouteName())],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
