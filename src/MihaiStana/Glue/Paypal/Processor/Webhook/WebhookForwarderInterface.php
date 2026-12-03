<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Processor\Webhook;

use Generated\Shared\Transfer\GlueRequestTransfer;
use Generated\Shared\Transfer\GlueResponseTransfer;

interface WebhookForwarderInterface
{
    /**
     * Specification:
     * - Forwards the raw body and the `PAYPAL-*` transmission headers to Zed for verification and processing.
     * - Always answers HTTP 200 with the processing status; Zed errors are logged, not returned.
     */
    public function forwardWebhook(GlueRequestTransfer $glueRequestTransfer): GlueResponseTransfer;
}
