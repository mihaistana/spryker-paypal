<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Webhook;

use Generated\Shared\Transfer\PaypalWebhookEventTransfer;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * @link https://developer.paypal.com/api/rest/webhooks/event-names/
 */
class WebhookEventParser implements WebhookEventParserInterface
{
    protected const string RESOURCE_TYPE_CHECKOUT_ORDER = 'checkout-order';

    public function parse(string $rawBody): ?PaypalWebhookEventTransfer
    {
        $event = json_decode($rawBody, true);

        if (!is_array($event) || !is_string($event['id'] ?? null) || !is_string($event['event_type'] ?? null)) {
            return null;
        }

        $resourceType = is_string($event['resource_type'] ?? null) ? $event['resource_type'] : null;
        $resource = is_array($event['resource'] ?? null) ? $event['resource'] : [];
        $resourceId = is_scalar($resource['id'] ?? null) ? (string)$resource['id'] : null;

        return (new PaypalWebhookEventTransfer())
            ->setEventId($event['id'])
            ->setEventType($event['event_type'])
            ->setResourceType($resourceType)
            ->setResourceId($resourceId)
            ->setPaypalOrderId($this->resolvePaypalOrderId($resourceType, $resourceId, $resource))
            ->setStatus(PaypalConfig::WEBHOOK_STATUS_RECEIVED)
            ->setPayload($rawBody);
    }

    /**
     * @param array<mixed> $resource
     */
    protected function resolvePaypalOrderId(?string $resourceType, ?string $resourceId, array $resource): ?string
    {
        if ($resourceType === static::RESOURCE_TYPE_CHECKOUT_ORDER) {
            return $resourceId;
        }

        $orderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;

        return is_string($orderId) ? $orderId : null;
    }
}
