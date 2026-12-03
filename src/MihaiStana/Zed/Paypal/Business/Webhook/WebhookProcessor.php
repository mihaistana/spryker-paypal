<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Webhook;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalWebhookEventTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentSynchronizerInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalEntityManagerInterface;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;
use Spryker\Shared\Log\LoggerTrait;
use Throwable;

class WebhookProcessor implements WebhookProcessorInterface
{
    use LoggerTrait;

    protected const string MESSAGE_NOT_CONFIGURED = 'PayPal webhook rejected: PaypalConstants::WEBHOOK_ID is not configured.';

    protected const string MESSAGE_INVALID_SIGNATURE = 'PayPal webhook rejected: signature verification failed.';

    protected const string MESSAGE_PROCESSING_FAILED = 'PayPal webhook processing failed.';

    protected const string ERROR_NO_ORDER_ID = 'Event does not reference a PayPal order.';

    protected const string ERROR_UNKNOWN_ORDER = 'No payment found for the PayPal order.';

    protected const string ERROR_EVENT_TYPE_NOT_HANDLED = 'Event type is not handled.';

    public function __construct(
        protected WebhookEventParserInterface $webhookEventParser,
        protected PaypalApiInterface $paypalApi,
        protected PaypalPaymentSynchronizerInterface $paypalPaymentSynchronizer,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaypalEntityManagerInterface $paypalEntityManager,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function processWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer
    {
        $paypalWebhookEventTransfer = $this->webhookEventParser->parse((string)$paypalWebhookRequestTransfer->getRawBody());

        if ($paypalWebhookEventTransfer === null) {
            return $this->createResponse(false, PaypalConfig::WEBHOOK_STATUS_INVALID_PAYLOAD, null);
        }

        $eventId = $paypalWebhookEventTransfer->getEventIdOrFail();
        $webhookId = $this->paypalConfig->getWebhookId();

        if ($webhookId === '') {
            $this->getLogger()->error(static::MESSAGE_NOT_CONFIGURED, ['eventId' => $eventId]);

            return $this->createResponse(false, PaypalConfig::WEBHOOK_STATUS_NOT_CONFIGURED, $eventId);
        }

        if (!$this->paypalApi->verifyWebhookSignature($paypalWebhookRequestTransfer, $webhookId)) {
            $this->getLogger()->warning(static::MESSAGE_INVALID_SIGNATURE, [
                'eventId' => $eventId,
                'eventType' => $paypalWebhookEventTransfer->getEventType(),
                'transmissionId' => $paypalWebhookRequestTransfer->getTransmissionId(),
            ]);

            return $this->createResponse(false, PaypalConfig::WEBHOOK_STATUS_INVALID_SIGNATURE, $eventId);
        }

        $storedPaypalWebhookEventTransfer = $this->storeEvent($paypalWebhookEventTransfer);

        if ($storedPaypalWebhookEventTransfer === null) {
            return $this->createResponse(true, PaypalConfig::WEBHOOK_STATUS_DUPLICATE, $eventId);
        }

        $processedPaypalWebhookEventTransfer = $this->handleEvent($storedPaypalWebhookEventTransfer);
        $this->paypalEntityManager->updateWebhookEventStatus($processedPaypalWebhookEventTransfer);

        return $this->createResponse(
            $processedPaypalWebhookEventTransfer->getStatus() !== PaypalConfig::WEBHOOK_STATUS_FAILED,
            $processedPaypalWebhookEventTransfer->getStatusOrFail(),
            $eventId,
        );
    }

    /**
     * Returns null for events that were already handled; events whose earlier processing failed are handled again.
     */
    protected function storeEvent(PaypalWebhookEventTransfer $paypalWebhookEventTransfer): ?PaypalWebhookEventTransfer
    {
        $existingPaypalWebhookEventTransfer = $this->paypalRepository->findWebhookEventByEventId($paypalWebhookEventTransfer->getEventIdOrFail());

        if ($existingPaypalWebhookEventTransfer === null) {
            return $this->paypalEntityManager->createWebhookEvent($paypalWebhookEventTransfer);
        }

        if ($existingPaypalWebhookEventTransfer->getStatus() !== PaypalConfig::WEBHOOK_STATUS_FAILED) {
            return null;
        }

        return (clone $paypalWebhookEventTransfer)->setIdPaypalWebhookEvent($existingPaypalWebhookEventTransfer->getIdPaypalWebhookEvent());
    }

    protected function handleEvent(PaypalWebhookEventTransfer $paypalWebhookEventTransfer): PaypalWebhookEventTransfer
    {
        $handledPaypalWebhookEventTransfer = (clone $paypalWebhookEventTransfer)->setErrorMessage(null);

        if (!in_array($paypalWebhookEventTransfer->getEventType(), $this->paypalConfig->getHandledWebhookEventTypes(), true)) {
            return $handledPaypalWebhookEventTransfer->setStatus(PaypalConfig::WEBHOOK_STATUS_IGNORED)->setErrorMessage(static::ERROR_EVENT_TYPE_NOT_HANDLED);
        }

        if ($paypalWebhookEventTransfer->getPaypalOrderId() === null) {
            return $handledPaypalWebhookEventTransfer->setStatus(PaypalConfig::WEBHOOK_STATUS_IGNORED)->setErrorMessage(static::ERROR_NO_ORDER_ID);
        }

        try {
            $paypalPaymentTransfer = $this->paypalPaymentSynchronizer->synchronizePayment(
                (new PaypalPaymentCriteriaTransfer())->setPaypalOrderId($paypalWebhookEventTransfer->getPaypalOrderId()),
            );
        } catch (Throwable $throwable) {
            $this->getLogger()->error(static::MESSAGE_PROCESSING_FAILED, [
                'eventId' => $paypalWebhookEventTransfer->getEventId(),
                'exception' => $throwable,
            ]);

            return $handledPaypalWebhookEventTransfer->setStatus(PaypalConfig::WEBHOOK_STATUS_FAILED)->setErrorMessage($throwable->getMessage());
        }

        if ($paypalPaymentTransfer === null) {
            return $handledPaypalWebhookEventTransfer->setStatus(PaypalConfig::WEBHOOK_STATUS_IGNORED)->setErrorMessage(static::ERROR_UNKNOWN_ORDER);
        }

        return $handledPaypalWebhookEventTransfer->setStatus(PaypalConfig::WEBHOOK_STATUS_PROCESSED);
    }

    protected function createResponse(bool $isSuccessful, string $status, ?string $eventId): PaypalWebhookResponseTransfer
    {
        return (new PaypalWebhookResponseTransfer())
            ->setIsSuccessful($isSuccessful)
            ->setStatus($status)
            ->setEventId($eventId);
    }
}
