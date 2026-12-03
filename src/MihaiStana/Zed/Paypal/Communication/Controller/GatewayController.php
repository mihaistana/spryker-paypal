<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication\Controller;

use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\Kernel\Communication\Controller\AbstractGatewayController;

/**
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 * @method \MihaiStana\Zed\Paypal\Communication\PaypalCommunicationFactory getFactory()
 */
class GatewayController extends AbstractGatewayController
{
    public function processWebhookAction(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer
    {
        return $this->getFacade()->processPaypalWebhook($paypalWebhookRequestTransfer);
    }

    public function completeOrderAction(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFacade()->completePaypalOrder($paypalPaymentCriteriaTransfer);
    }

    public function createExpressOrderAction(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFacade()->createPaypalExpressOrder($quoteTransfer);
    }

    public function approveExpressOrderAction(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer
    {
        return $this->getFacade()->approvePaypalExpressOrder($paypalExpressApprovalRequestTransfer);
    }
}
