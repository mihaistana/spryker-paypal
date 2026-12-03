<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication\Plugin\Oms\Condition;

use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * Register as `Paypal/IsPaymentFailed`. True when creating, authorizing or capturing the payment failed permanently.
 *
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Communication\PaypalCommunicationFactory getFactory()
 */
class PaypalIsPaymentFailedConditionPlugin extends AbstractPaymentStatusConditionPlugin
{
    /**
     * @return list<string>
     */
    protected function getStatuses(): array
    {
        return PaypalConfig::PAYMENT_STATUSES_FAILED;
    }
}
