<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Controller;

use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Yves\Kernel\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

/**
 * @method \MihaiStana\Client\Paypal\PaypalClientInterface getClient()
 * @method \MihaiStana\Yves\Paypal\PaypalFactory getFactory()
 */
class WebhookController extends AbstractController
{
    use LoggerTrait;

    protected const string MESSAGE_FORWARDING_FAILED = 'Forwarding the PayPal webhook to Zed failed.';

    /**
     * Always answers HTTP 200: PayPal must not retry events that were rejected on purpose, and payments that
     * are not updated by a webhook are still synchronized by the OMS.
     */
    public function indexAction(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();

        $paypalWebhookRequestTransfer = (new PaypalWebhookRequestTransfer())
            ->setRawBody($rawBody)
            ->setAuthAlgo($request->headers->get('PAYPAL-AUTH-ALGO'))
            ->setCertUrl($request->headers->get('PAYPAL-CERT-URL'))
            ->setTransmissionId($request->headers->get('PAYPAL-TRANSMISSION-ID'))
            ->setTransmissionSig($request->headers->get('PAYPAL-TRANSMISSION-SIG'))
            ->setTransmissionTime($request->headers->get('PAYPAL-TRANSMISSION-TIME'));

        try {
            $paypalWebhookResponseTransfer = $this->getClient()->processWebhook($paypalWebhookRequestTransfer);
        } catch (Throwable $throwable) {
            $this->getLogger()->error(static::MESSAGE_FORWARDING_FAILED, ['exception' => $throwable]);

            return new JsonResponse(['status' => 'error']);
        }

        return new JsonResponse(['status' => $paypalWebhookResponseTransfer->getStatus()]);
    }
}
