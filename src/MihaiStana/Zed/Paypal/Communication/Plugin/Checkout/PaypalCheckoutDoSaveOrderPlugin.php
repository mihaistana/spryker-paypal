<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication\Plugin\Checkout;

use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use Spryker\Zed\CheckoutExtension\Dependency\Plugin\CheckoutDoSaveOrderInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Communication\PaypalCommunicationFactory getFactory()
 */
class PaypalCheckoutDoSaveOrderPlugin extends AbstractPlugin implements CheckoutDoSaveOrderInterface
{
    /**
     * {@inheritDoc}
     * - Persists the PayPal payment of the placed order when PayPal is the selected payment method.
     *
     * @api
     */
    public function saveOrder(QuoteTransfer $quoteTransfer, SaveOrderTransfer $saveOrderTransfer): void
    {
        $this->getFacade()->savePaypalPayment($quoteTransfer, $saveOrderTransfer);
    }
}
