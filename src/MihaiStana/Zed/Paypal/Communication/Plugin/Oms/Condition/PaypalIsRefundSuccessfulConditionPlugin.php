<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication\Plugin\Oms\Condition;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Orm\Zed\Sales\Persistence\SpySalesOrderItem;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\Oms\Dependency\Plugin\Condition\ConditionInterface;

/**
 * Register as `Paypal/IsRefundSuccessful`.
 *
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Communication\PaypalCommunicationFactory getFactory()
 */
class PaypalIsRefundSuccessfulConditionPlugin extends AbstractPlugin implements ConditionInterface
{
    /**
     * {@inheritDoc}
     * - Returns true when the latest PayPal refund of the item's order succeeded.
     *
     * @api
     *
     * @param \Orm\Zed\Sales\Persistence\SpySalesOrderItem $orderItem
     */
    public function check(SpySalesOrderItem $orderItem): bool
    {
        return $this->getFacade()->isLatestPaypalTransactionSuccessful(
            (new PaypalPaymentCriteriaTransfer())->setIdSalesOrder($orderItem->getFkSalesOrder()),
            PaypalConfig::TRANSACTION_TYPE_REFUND,
        );
    }
}
