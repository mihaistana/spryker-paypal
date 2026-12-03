<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Mapper;

use Generated\Shared\Transfer\PaypalCaptureRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalRefundRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;

interface RequestPayloadMapperInterface
{
    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function mapPaypalOrderRequestTransferToPayload(PaypalOrderRequestTransfer $paypalOrderRequestTransfer, array $payload): array;

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function mapPaypalCaptureRequestTransferToPayload(PaypalCaptureRequestTransfer $paypalCaptureRequestTransfer, array $payload): array;

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function mapPaypalRefundRequestTransferToPayload(PaypalRefundRequestTransfer $paypalRefundRequestTransfer, array $payload): array;

    /**
     * Specification:
     * - Builds the `verify-webhook-signature` body with the received event embedded verbatim, so PayPal
     *   verifies the exact bytes it signed (decoding and re-encoding would e.g. turn `{}` into `[]`).
     * - Returns null when the raw body is not a JSON object.
     */
    public function mapPaypalWebhookRequestTransferToVerificationRawBody(
        PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer,
        string $webhookId
    ): ?string;

    /**
     * Specification:
     * - Maps the final order data to JSON Patch operations on the default purchase unit.
     * - Replaces `amount`, `items` (when present) and `shipping` (when an address is set); adds `invoice_id` and `custom_id`.
     *
     * @param list<array<string, mixed>> $operations
     *
     * @return list<array<string, mixed>>
     */
    public function mapPaypalOrderRequestTransferToPatchOperations(PaypalOrderRequestTransfer $paypalOrderRequestTransfer, array $operations): array;
}
