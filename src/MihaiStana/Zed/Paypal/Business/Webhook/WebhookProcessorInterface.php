<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Webhook;

use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;

interface WebhookProcessorInterface
{
    /**
     * Specification:
     * - Verifies the signature with PayPal (`verify-webhook-signature`) using `PaypalConstants::WEBHOOK_ID`.
     * - Rejects the event without storing it when the webhook id is not configured, the body is invalid
     *   or the signature does not verify.
     * - Stores verified events once per PayPal event id; redelivered events are skipped unless the
     *   previous processing failed.
     * - Synchronizes the related payment for handled event types; events of unknown orders are ignored.
     * - Never throws: unexpected errors mark the event as `failed`.
     */
    public function processWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer;
}
