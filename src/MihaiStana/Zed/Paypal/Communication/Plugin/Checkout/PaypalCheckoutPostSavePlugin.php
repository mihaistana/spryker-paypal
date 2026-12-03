<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication\Plugin\Checkout;

use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Spryker\Zed\CheckoutExtension\Dependency\Plugin\CheckoutPostSaveInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Communication\PaypalCommunicationFactory getFactory()
 */
class PaypalCheckoutPostSavePlugin extends AbstractPlugin implements CheckoutPostSaveInterface
{
    /**
     * {@inheritDoc}
     * - Creates the PayPal order for a placed order paid with PayPal.
     * - Sets an external redirect to the PayPal approve link, or a checkout error when the order cannot be created.
     *
     * @api
     */
    public function executeHook(QuoteTransfer $quoteTransfer, CheckoutResponseTransfer $checkoutResponseTransfer): void
    {
        $this->getFacade()->expandCheckoutResponseWithPaypalRedirect($quoteTransfer, $checkoutResponseTransfer);
    }
}
