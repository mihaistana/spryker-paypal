<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Processor\Webhook;

use Generated\Shared\Transfer\GlueRequestTransfer;
use Generated\Shared\Transfer\GlueResponseTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use MihaiStana\Client\Paypal\PaypalClientInterface;
use Spryker\Shared\Log\LoggerTrait;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class WebhookForwarder implements WebhookForwarderInterface
{
    use LoggerTrait;

    protected const string MESSAGE_FORWARDING_FAILED = 'Forwarding the PayPal webhook to Zed failed.';

    protected const string STATUS_ERROR = 'error';

    public function __construct(protected PaypalClientInterface $paypalClient)
    {
    }

    public function forwardWebhook(GlueRequestTransfer $glueRequestTransfer): GlueResponseTransfer
    {
        $meta = $glueRequestTransfer->getMeta();

        $paypalWebhookRequestTransfer = (new PaypalWebhookRequestTransfer())
            ->setRawBody((string)$glueRequestTransfer->getContent())
            ->setAuthAlgo($this->getHeader($meta, 'paypal-auth-algo'))
            ->setCertUrl($this->getHeader($meta, 'paypal-cert-url'))
            ->setTransmissionId($this->getHeader($meta, 'paypal-transmission-id'))
            ->setTransmissionSig($this->getHeader($meta, 'paypal-transmission-sig'))
            ->setTransmissionTime($this->getHeader($meta, 'paypal-transmission-time'));

        try {
            $status = $this->paypalClient->processWebhook($paypalWebhookRequestTransfer)->getStatus();
        } catch (Throwable $throwable) {
            $this->getLogger()->error(static::MESSAGE_FORWARDING_FAILED, ['exception' => $throwable]);
            $status = static::STATUS_ERROR;
        }

        return (new GlueResponseTransfer())
            ->setHttpStatus(Response::HTTP_OK)
            ->setContent((string)json_encode(['status' => $status]))
            ->setMeta(['Content-Type' => 'application/json']);
    }

    /**
     * Symfony stores headers lower-cased with a list of values.
     *
     * @param array<string, mixed> $meta
     */
    protected function getHeader(array $meta, string $name): ?string
    {
        $value = $meta[$name] ?? null;

        if (is_array($value)) {
            $value = reset($value);
        }

        return is_string($value) ? $value : null;
    }
}
