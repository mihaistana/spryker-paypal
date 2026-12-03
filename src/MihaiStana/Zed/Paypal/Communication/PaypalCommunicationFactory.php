<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Communication;

use MihaiStana\Zed\Paypal\PaypalDependencyProvider;
use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;
use Spryker\Zed\Refund\Business\RefundFacadeInterface;

/**
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface getRepository()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalEntityManagerInterface getEntityManager()
 * @method \MihaiStana\Zed\Paypal\Business\PaypalFacadeInterface getFacade()
 */
class PaypalCommunicationFactory extends AbstractCommunicationFactory
{
    public function getRefundFacade(): RefundFacadeInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::FACADE_REFUND);
    }
}
