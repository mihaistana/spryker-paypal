<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Controller;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Spryker\Yves\Kernel\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * @method \MihaiStana\Client\Paypal\PaypalClientInterface getClient()
 * @method \MihaiStana\Yves\Paypal\PaypalFactory getFactory()
 * @method \MihaiStana\Yves\Paypal\PaypalConfig getConfig()
 */
class CheckoutController extends AbstractController
{
    protected const string QUERY_PARAMETER_TOKEN = 'token';

    /**
     * PayPal redirects the buyer here after approving the payment, with the PayPal order id as `token`.
     */
    public function returnAction(Request $request): RedirectResponse
    {
        $paypalOrderId = (string)$request->query->get(static::QUERY_PARAMETER_TOKEN, '');
        $config = $this->getFactory()->getConfig();

        if ($paypalOrderId === '') {
            $this->addErrorMessage($config->getPaymentFailedMessage());

            return $this->redirectResponseInternal($config->getCartRouteName());
        }

        $paypalOrderResponseTransfer = $this->getClient()->completeOrder(
            (new PaypalPaymentCriteriaTransfer())->setPaypalOrderId($paypalOrderId),
        );

        if ($paypalOrderResponseTransfer->getIsSuccessful()) {
            return $this->redirectAfterPayment($paypalOrderResponseTransfer);
        }

        // PayPal explains on its page why the buyer has to approve again; a flash message here would only show up
        // on the next shop page, typically the success page.
        if ($paypalOrderResponseTransfer->getIsRecoverable() && $paypalOrderResponseTransfer->getApproveUrl() !== null) {
            return $this->redirectResponseExternal($paypalOrderResponseTransfer->getApproveUrl());
        }

        // The order is cancelled by the OMS; without detaching it, the next checkout reuses its order reference.
        $this->getFactory()->createCheckoutQuoteUpdater()->detachPlacedOrder($paypalOrderResponseTransfer->getOrderReference());
        $this->addErrorMessage($config->getPaymentFailedMessage());

        return $this->redirectResponseInternal($config->getCartRouteName());
    }

    /**
     * PayPal redirects the buyer here after cancelling on the PayPal page. The order stays pending until
     * the OMS expires it, so a buyer who goes back to PayPal and pays is not charged for a cancelled order.
     * The quote is detached from that order, so checking out again places a new one.
     */
    public function cancelAction(): RedirectResponse
    {
        $config = $this->getFactory()->getConfig();
        $this->getFactory()->createCheckoutQuoteUpdater()->detachPlacedOrder();
        $this->addInfoMessage($config->getPaymentCancelledMessage());

        return $this->redirectResponseInternal($config->getCartRouteName());
    }

    protected function redirectAfterPayment(PaypalOrderResponseTransfer $paypalOrderResponseTransfer): RedirectResponse
    {
        $config = $this->getFactory()->getConfig();

        if ($this->getFactory()->createCheckoutQuoteUpdater()->prepareForSuccessStep($paypalOrderResponseTransfer->getOrderReference())) {
            return $this->redirectResponseInternal($config->getCheckoutSuccessRouteName());
        }

        $this->addSuccessMessage($config->getPaymentReceivedMessage());

        return $this->redirectResponseInternal($config->getHomeRouteName());
    }
}
