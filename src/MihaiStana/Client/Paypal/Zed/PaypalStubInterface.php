<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Client\Paypal\Zed;

use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;

interface PaypalStubInterface
{
    public function processWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer;

    public function completeOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer;

    public function createExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer;

    public function approveExpressOrder(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer;
}
