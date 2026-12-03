<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Client\Paypal;

use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Client\Kernel\AbstractClient;

/**
 * @method \MihaiStana\Client\Paypal\PaypalFactory getFactory()
 */
class PaypalClient extends AbstractClient implements PaypalClientInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function processWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer
    {
        return $this->getFactory()->createZedStub()->processWebhook($paypalWebhookRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function completeOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFactory()->createZedStub()->completeOrder($paypalPaymentCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function createExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFactory()->createZedStub()->createExpressOrder($quoteTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function approveExpressOrder(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer
    {
        return $this->getFactory()->createZedStub()->approveExpressOrder($paypalExpressApprovalRequestTransfer);
    }
}
