<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Persistence;

use MihaiStana\Zed\Paypal\Persistence\Propel\Mapper\PaypalPersistenceMapper;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalPaymentQuery;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalPaymentTransactionQuery;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalWebhookEventQuery;
use Spryker\Zed\Kernel\Persistence\AbstractPersistenceFactory;

/**
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface getRepository()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalEntityManagerInterface getEntityManager()
 */
class PaypalPersistenceFactory extends AbstractPersistenceFactory
{
    public function createPaymentQuery(): SpyMspPaypalPaymentQuery
    {
        return SpyMspPaypalPaymentQuery::create();
    }

    public function createPaymentTransactionQuery(): SpyMspPaypalPaymentTransactionQuery
    {
        return SpyMspPaypalPaymentTransactionQuery::create();
    }

    public function createWebhookEventQuery(): SpyMspPaypalWebhookEventQuery
    {
        return SpyMspPaypalWebhookEventQuery::create();
    }

    public function createPaypalPersistenceMapper(): PaypalPersistenceMapper
    {
        return new PaypalPersistenceMapper();
    }
}
