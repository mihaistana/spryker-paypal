<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Webhook;

use Generated\Shared\Transfer\PaypalWebhookEventTransfer;

interface WebhookEventParserInterface
{
    /**
     * Specification:
     * - Parses a PayPal webhook body into a `PaypalWebhookEventTransfer` with the raw body as payload.
     * - Resolves the PayPal order id: the resource id for `checkout-order` resources, otherwise
     *   `resource.supplementary_data.related_ids.order_id` (captures, authorizations).
     * - Returns null when the body is not a JSON object with `id` and `event_type`.
     */
    public function parse(string $rawBody): ?PaypalWebhookEventTransfer;
}
