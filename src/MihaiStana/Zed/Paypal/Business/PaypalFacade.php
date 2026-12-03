<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business;

use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\PaypalWebhookRequestTransfer;
use Generated\Shared\Transfer\PaypalWebhookResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RefundTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentRequestTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentResponseTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \MihaiStana\Zed\Paypal\Business\PaypalBusinessFactory getFactory()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface getRepository()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalEntityManagerInterface getEntityManager()
 */
class PaypalFacade extends AbstractFacade implements PaypalFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function createPaypalOrder(PaypalCreateOrderRequestTransfer $paypalCreateOrderRequestTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFactory()->createPaypalOrderCreator()->createOrder($paypalCreateOrderRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getPaypalOrder(PaypalOrderActionRequestTransfer $paypalOrderActionRequestTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFactory()->createPaypalApi()->getOrder($paypalOrderActionRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function findPaypalPayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer
    {
        return $this->getRepository()->findPayment($paypalPaymentCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function savePaypalPayment(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): void
    {
        $this->getFactory()->createPaymentSaver()->saveOrderPayment($quoteTransfer, $saveOrderTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function completePaypalOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFactory()->createPaypalOrderCompleter()->completeOrder($paypalPaymentCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function synchronizePaypalPayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer
    {
        return $this->getFactory()->createPaypalPaymentSynchronizer()->synchronizePayment($paypalPaymentCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function capturePaypalAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer
    {
        return $this->getFactory()->createAuthorizationCapturer()->captureAuthorization($paypalPaymentCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function voidPaypalAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer
    {
        return $this->getFactory()->createAuthorizationVoider()->voidAuthorization($paypalPaymentCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function refundPaypalPayment(RefundTransfer $refundTransfer): PaypalTransactionResponseTransfer
    {
        return $this->getFactory()->createPaymentRefunder()->refundPayment($refundTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     *
     * @param list<string> $statuses
     */
    public function isPaypalPaymentInStatus(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, array $statuses): bool
    {
        return $this->getFactory()->createPaymentConditionChecker()->isPaymentInStatus($paypalPaymentCriteriaTransfer, $statuses);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function isLatestPaypalTransactionSuccessful(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer, string $transactionType): bool
    {
        return $this->getFactory()->createPaymentConditionChecker()->isLatestTransactionSuccessful($paypalPaymentCriteriaTransfer, $transactionType);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function processPaypalWebhook(PaypalWebhookRequestTransfer $paypalWebhookRequestTransfer): PaypalWebhookResponseTransfer
    {
        return $this->getFactory()->createWebhookProcessor()->processWebhook($paypalWebhookRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function expandCheckoutResponseWithPaypalRedirect(
        QuoteTransfer $quoteTransfer,
        CheckoutResponseTransfer $checkoutResponseTransfer
    ): CheckoutResponseTransfer {
        return $this->getFactory()->createCheckoutResponseExpander()->expandWithPaypalRedirect($quoteTransfer, $checkoutResponseTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function isPaypalOrderPaymentUpdate(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): bool
    {
        return $this->getFactory()->createOrderPaymentUpdater()->isApplicable($updateOrderPaymentRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function updatePaypalOrderPayment(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): UpdateOrderPaymentResponseTransfer
    {
        return $this->getFactory()->createOrderPaymentUpdater()->updateOrderPayment($updateOrderPaymentRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function createPaypalExpressOrder(QuoteTransfer $quoteTransfer): PaypalOrderResponseTransfer
    {
        return $this->getFactory()->createExpressOrderCreator()->createExpressOrder($quoteTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function approvePaypalExpressOrder(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer
    {
        return $this->getFactory()->createExpressOrderApprover()->approveExpressOrder($paypalExpressApprovalRequestTransfer);
    }
}
