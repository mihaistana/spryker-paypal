<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication\Plugin\OrderPaymentsRestApi;

use Generated\Shared\Transfer\UpdateOrderPaymentRequestTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentResponseTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\OrderPaymentsRestApiExtension\Dependency\Plugin\OrderPaymentUpdaterPluginInterface;

/**
 * Confirms PayPal payments of headless checkouts via `POST /order-payments`:
 *
 * ```json
 * {"data": {"type": "order-payments", "attributes": {"paymentIdentifier": "<PayPal token>", "dataPayload": [{"provider": "Paypal"}]}}}
 * ```
 *
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Communication\PaypalCommunicationFactory getFactory()
 */
class PaypalOrderPaymentUpdaterPlugin extends AbstractPlugin implements OrderPaymentUpdaterPluginInterface
{
    /**
     * {@inheritDoc}
     * - Applicable when `paymentIdentifier` is set and `dataPayload` contains `provider: Paypal`.
     *
     * @api
     */
    public function isApplicable(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): bool
    {
        return $this->getFacade()->isPaypalOrderPaymentUpdate($updateOrderPaymentRequestTransfer);
    }

    /**
     * {@inheritDoc}
     * - Completes the PayPal order and reports `paymentStatus`, `orderReference` and, for declined funding sources,
     *   the `approveUrl` in `dataPayload`.
     *
     * @api
     */
    public function updateOrderPayment(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): UpdateOrderPaymentResponseTransfer
    {
        return $this->getFacade()->updatePaypalOrderPayment($updateOrderPaymentRequestTransfer);
    }
}
