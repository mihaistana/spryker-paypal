<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Persistence;

use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalWebhookEventTransfer;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalPayment;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalPaymentTransaction;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalWebhookEvent;
use Propel\Runtime\Exception\PropelException;
use Spryker\Zed\Kernel\Persistence\AbstractEntityManager;

/**
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalPersistenceFactory getFactory()
 */
class PaypalEntityManager extends AbstractEntityManager implements PaypalEntityManagerInterface
{
    public function savePayment(PaypalPaymentTransfer $paypalPaymentTransfer): PaypalPaymentTransfer
    {
        $paymentEntity = $this->findOrCreatePaymentEntity($paypalPaymentTransfer->getIdPaypalPayment());
        $persistenceMapper = $this->getFactory()->createPaypalPersistenceMapper();

        $paymentEntity = $persistenceMapper->mapPaypalPaymentTransferToPaymentEntity($paypalPaymentTransfer, $paymentEntity);
        $paymentEntity->save();

        return $persistenceMapper->mapPaymentEntityToPaypalPaymentTransfer($paymentEntity, new PaypalPaymentTransfer());
    }

    public function createPaymentTransaction(PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer): PaypalPaymentTransactionTransfer
    {
        $persistenceMapper = $this->getFactory()->createPaypalPersistenceMapper();

        $transactionEntity = $persistenceMapper->mapPaypalPaymentTransactionTransferToTransactionEntity(
            $paypalPaymentTransactionTransfer,
            new SpyMspPaypalPaymentTransaction(),
        );
        $transactionEntity->save();

        return $persistenceMapper->mapTransactionEntityToPaypalPaymentTransactionTransfer(
            $transactionEntity,
            (new PaypalPaymentTransactionTransfer())->setError($paypalPaymentTransactionTransfer->getError()),
        );
    }

    public function createWebhookEvent(PaypalWebhookEventTransfer $paypalWebhookEventTransfer): ?PaypalWebhookEventTransfer
    {
        $persistenceMapper = $this->getFactory()->createPaypalPersistenceMapper();
        $webhookEventEntity = $persistenceMapper->mapPaypalWebhookEventTransferToWebhookEventEntity(
            $paypalWebhookEventTransfer,
            new SpyMspPaypalWebhookEvent(),
        );

        try {
            $webhookEventEntity->save();
        } catch (PropelException $exception) {
            if ($this->isDuplicate($paypalWebhookEventTransfer->getEventIdOrFail())) {
                return null;
            }

            throw $exception;
        }

        return (clone $paypalWebhookEventTransfer)->setIdPaypalWebhookEvent($webhookEventEntity->getIdMspPaypalWebhookEvent());
    }

    public function updateWebhookEventStatus(PaypalWebhookEventTransfer $paypalWebhookEventTransfer): void
    {
        $this->getFactory()
            ->createWebhookEventQuery()
            ->filterByIdMspPaypalWebhookEvent($paypalWebhookEventTransfer->getIdPaypalWebhookEventOrFail())
            ->update([
                'Status' => $paypalWebhookEventTransfer->getStatusOrFail(),
                'ErrorMessage' => $paypalWebhookEventTransfer->getErrorMessage(),
                'PaypalOrderId' => $paypalWebhookEventTransfer->getPaypalOrderId(),
            ]);
    }

    protected function isDuplicate(string $eventId): bool
    {
        return $this->getFactory()->createWebhookEventQuery()->filterByEventId($eventId)->exists();
    }

    protected function findOrCreatePaymentEntity(?int $idPaypalPayment): SpyMspPaypalPayment
    {
        if ($idPaypalPayment === null) {
            return new SpyMspPaypalPayment();
        }

        return $this->getFactory()
            ->createPaymentQuery()
            ->filterByIdMspPaypalPayment($idPaypalPayment)
            ->findOne() ?? new SpyMspPaypalPayment();
    }
}
