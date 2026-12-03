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
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class PaypalStub implements PaypalStubInterface
{
    public function __construct(protected ZedRequestClientInterface $zedRequestClient)
    {
    }

    public function processWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer
    {
        /** @var \Generated\Shared\Transfer\PaypalWebhookResponseTransfer $paypalWebhookResponseTransfer */
        $paypalWebhookResponseTransfer = $this->zedRequestClient->call('/paypal/gateway/process-webhook', $paypalWebhookRequestTransfer);

        return $paypalWebhookResponseTransfer;
    }

    public function completeOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer
    {
        /** @var \Generated\Shared\Transfer\PaypalOrderResponseTransfer $paypalOrderResponseTransfer */
        $paypalOrderResponseTransfer = $this->zedRequestClient->call('/paypal/gateway/complete-order', $paypalPaymentCriteriaTransfer);

        return $paypalOrderResponseTransfer;
    }

    public function createExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer
    {
        /** @var \Generated\Shared\Transfer\PaypalOrderResponseTransfer $paypalOrderResponseTransfer */
        $paypalOrderResponseTransfer = $this->zedRequestClient->call('/paypal/gateway/create-express-order', $quoteTransfer);

        return $paypalOrderResponseTransfer;
    }

    public function approveExpressOrder(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer
    {
        /** @var \Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer $paypalExpressApprovalResponseTransfer */
        $paypalExpressApprovalResponseTransfer = $this->zedRequestClient->call('/paypal/gateway/approve-express-order', $paypalExpressApprovalRequestTransfer);

        return $paypalExpressApprovalResponseTransfer;
    }
}
