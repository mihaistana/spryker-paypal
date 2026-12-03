<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication\Plugin\Oms\Condition;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Orm\Zed\Sales\Persistence\SpySalesOrderItem;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\Oms\Dependency\Plugin\Condition\ConditionInterface;

/**
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Communication\PaypalCommunicationFactory getFactory()
 */
abstract class AbstractPaymentStatusConditionPlugin extends AbstractPlugin implements ConditionInterface
{
    /**
     * {@inheritDoc}
     * - Returns true when the PayPal payment of the item's order is in one of the statuses of this condition.
     *
     * @api
     *
     * @param \Orm\Zed\Sales\Persistence\SpySalesOrderItem $orderItem
     */
    public function check(SpySalesOrderItem $orderItem): bool
    {
        return $this->getFacade()->isPaypalPaymentInStatus(
            (new PaypalPaymentCriteriaTransfer())->setIdSalesOrder($orderItem->getFkSalesOrder()),
            $this->getStatuses(),
        );
    }

    /**
     * @return list<string>
     */
    abstract protected function getStatuses(): array;
}
