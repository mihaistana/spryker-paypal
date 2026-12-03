<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Persistence;

use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalWebhookEventTransfer;
use Propel\Runtime\ActiveQuery\Criteria;
use Spryker\Zed\Kernel\Persistence\AbstractRepository;

/**
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalPersistenceFactory getFactory()
 */
class PaypalRepository extends AbstractRepository implements PaypalRepositoryInterface
{
    public function findPayment(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): ?PaypalPaymentTransfer
    {
        if ($paypalPaymentCriteriaTransfer->getIdSalesOrder() === null && $paypalPaymentCriteriaTransfer->getPaypalOrderId() === null) {
            return null;
        }

        $paymentQuery = $this->getFactory()->createPaymentQuery();

        if ($paypalPaymentCriteriaTransfer->getIdSalesOrder() !== null) {
            $paymentQuery->filterByFkSalesOrder($paypalPaymentCriteriaTransfer->getIdSalesOrder());
        }

        if ($paypalPaymentCriteriaTransfer->getPaypalOrderId() !== null) {
            $paymentQuery->filterByPaypalOrderId($paypalPaymentCriteriaTransfer->getPaypalOrderId());
        }

        $paymentEntity = $paymentQuery->findOne();

        if ($paymentEntity === null) {
            return null;
        }

        return $this->getFactory()
            ->createPaypalPersistenceMapper()
            ->mapPaymentEntityToPaypalPaymentTransfer($paymentEntity, new PaypalPaymentTransfer());
    }

    public function findLatestPaymentTransaction(int $idPaypalPayment, string $type): ?PaypalPaymentTransactionTransfer
    {
        $transactionEntity = $this->getFactory()
            ->createPaymentTransactionQuery()
            ->filterByFkMspPaypalPayment($idPaypalPayment)
            ->filterByType($type)
            ->orderByIdMspPaypalPaymentTransaction(Criteria::DESC)
            ->findOne();

        if ($transactionEntity === null) {
            return null;
        }

        return $this->getFactory()
            ->createPaypalPersistenceMapper()
            ->mapTransactionEntityToPaypalPaymentTransactionTransfer($transactionEntity, new PaypalPaymentTransactionTransfer());
    }

    public function findWebhookEventByEventId(string $eventId): ?PaypalWebhookEventTransfer
    {
        $webhookEventEntity = $this->getFactory()
            ->createWebhookEventQuery()
            ->filterByEventId($eventId)
            ->findOne();

        if ($webhookEventEntity === null) {
            return null;
        }

        return $this->getFactory()
            ->createPaypalPersistenceMapper()
            ->mapWebhookEventEntityToPaypalWebhookEventTransfer($webhookEventEntity, new PaypalWebhookEventTransfer());
    }
}
