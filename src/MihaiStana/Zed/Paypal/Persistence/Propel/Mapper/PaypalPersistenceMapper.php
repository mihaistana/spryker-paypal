<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Persistence\Propel\Mapper;

use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalWebhookEventTransfer;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalPayment;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalPaymentTransaction;
use Orm\Zed\Paypal\Persistence\SpyMspPaypalWebhookEvent;

class PaypalPersistenceMapper
{
    public function mapPaymentEntityToPaypalPaymentTransfer(
        SpyMspPaypalPayment $paymentEntity,
        PaypalPaymentTransfer $paypalPaymentTransfer,
    ): PaypalPaymentTransfer {
        return $paypalPaymentTransfer
            ->setIdPaypalPayment($paymentEntity->getIdMspPaypalPayment())
            ->setFkSalesOrder($paymentEntity->getFkSalesOrder())
            ->setOrderReference($paymentEntity->getOrderReference())
            ->setPaypalOrderId($paymentEntity->getPaypalOrderId())
            ->setIntent($paymentEntity->getIntent())
            ->setStatus($paymentEntity->getStatus())
            ->setPaypalOrderStatus($paymentEntity->getPaypalOrderStatus())
            ->setAuthorizationId($paymentEntity->getAuthorizationId())
            ->setCaptureId($paymentEntity->getCaptureId())
            ->setCurrencyCode($paymentEntity->getCurrencyCode())
            ->setAmount($paymentEntity->getAmount())
            ->setAmountCaptured($paymentEntity->getAmountCaptured())
            ->setAmountRefunded($paymentEntity->getAmountRefunded())
            ->setPayerId($paymentEntity->getPayerId())
            ->setApproveUrl($paymentEntity->getApproveUrl());
    }

    public function mapPaypalPaymentTransferToPaymentEntity(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        SpyMspPaypalPayment $paymentEntity,
    ): SpyMspPaypalPayment {
        return $paymentEntity
            ->setFkSalesOrder($paypalPaymentTransfer->getFkSalesOrderOrFail())
            ->setOrderReference($paypalPaymentTransfer->getOrderReference())
            ->setPaypalOrderId($paypalPaymentTransfer->getPaypalOrderId())
            ->setIntent($paypalPaymentTransfer->getIntentOrFail())
            ->setStatus($paypalPaymentTransfer->getStatusOrFail())
            ->setPaypalOrderStatus($paypalPaymentTransfer->getPaypalOrderStatus())
            ->setAuthorizationId($paypalPaymentTransfer->getAuthorizationId())
            ->setCaptureId($paypalPaymentTransfer->getCaptureId())
            ->setCurrencyCode($paypalPaymentTransfer->getCurrencyCodeOrFail())
            ->setAmount($paypalPaymentTransfer->getAmountOrFail())
            ->setAmountCaptured((int)$paypalPaymentTransfer->getAmountCaptured())
            ->setAmountRefunded((int)$paypalPaymentTransfer->getAmountRefunded())
            ->setPayerId($paypalPaymentTransfer->getPayerId())
            ->setApproveUrl($paypalPaymentTransfer->getApproveUrl());
    }

    public function mapPaypalPaymentTransactionTransferToTransactionEntity(
        PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer,
        SpyMspPaypalPaymentTransaction $transactionEntity,
    ): SpyMspPaypalPaymentTransaction {
        $paypalApiErrorTransfer = $paypalPaymentTransactionTransfer->getError();

        return $transactionEntity
            ->setFkMspPaypalPayment($paypalPaymentTransactionTransfer->getFkPaypalPaymentOrFail())
            ->setType($paypalPaymentTransactionTransfer->getTypeOrFail())
            ->setRequestId($paypalPaymentTransactionTransfer->getRequestId())
            ->setPaypalResourceId($paypalPaymentTransactionTransfer->getPaypalResourceId())
            ->setStatus($paypalPaymentTransactionTransfer->getStatus())
            ->setAmount($paypalPaymentTransactionTransfer->getAmount())
            ->setCurrencyCode($paypalPaymentTransactionTransfer->getCurrencyCode())
            ->setIsSuccessful((bool)$paypalPaymentTransactionTransfer->getIsSuccessful())
            ->setErrorName($paypalApiErrorTransfer?->getName())
            ->setErrorMessage($paypalApiErrorTransfer !== null ? $this->buildErrorMessage($paypalApiErrorTransfer->getMessage(), $paypalApiErrorTransfer->getIssues()) : null)
            ->setDebugId($paypalApiErrorTransfer?->getDebugId());
    }

    public function mapTransactionEntityToPaypalPaymentTransactionTransfer(
        SpyMspPaypalPaymentTransaction $transactionEntity,
        PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer,
    ): PaypalPaymentTransactionTransfer {
        return $paypalPaymentTransactionTransfer
            ->setIdPaypalPaymentTransaction($transactionEntity->getIdMspPaypalPaymentTransaction())
            ->setFkPaypalPayment($transactionEntity->getFkMspPaypalPayment())
            ->setType($transactionEntity->getType())
            ->setRequestId($transactionEntity->getRequestId())
            ->setPaypalResourceId($transactionEntity->getPaypalResourceId())
            ->setStatus($transactionEntity->getStatus())
            ->setAmount($transactionEntity->getAmount())
            ->setCurrencyCode($transactionEntity->getCurrencyCode())
            ->setIsSuccessful($transactionEntity->getIsSuccessful());
    }

    public function mapPaypalWebhookEventTransferToWebhookEventEntity(
        PaypalWebhookEventTransfer $paypalWebhookEventTransfer,
        SpyMspPaypalWebhookEvent $webhookEventEntity,
    ): SpyMspPaypalWebhookEvent {
        return $webhookEventEntity
            ->setEventId($paypalWebhookEventTransfer->getEventIdOrFail())
            ->setEventType($paypalWebhookEventTransfer->getEventTypeOrFail())
            ->setResourceType($paypalWebhookEventTransfer->getResourceType())
            ->setResourceId($paypalWebhookEventTransfer->getResourceId())
            ->setPaypalOrderId($paypalWebhookEventTransfer->getPaypalOrderId())
            ->setStatus($paypalWebhookEventTransfer->getStatusOrFail())
            ->setErrorMessage($paypalWebhookEventTransfer->getErrorMessage())
            ->setPayload($paypalWebhookEventTransfer->getPayloadOrFail());
    }

    public function mapWebhookEventEntityToPaypalWebhookEventTransfer(
        SpyMspPaypalWebhookEvent $webhookEventEntity,
        PaypalWebhookEventTransfer $paypalWebhookEventTransfer,
    ): PaypalWebhookEventTransfer {
        return $paypalWebhookEventTransfer
            ->setIdPaypalWebhookEvent($webhookEventEntity->getIdMspPaypalWebhookEvent())
            ->setEventId($webhookEventEntity->getEventId())
            ->setEventType($webhookEventEntity->getEventType())
            ->setResourceType($webhookEventEntity->getResourceType())
            ->setResourceId($webhookEventEntity->getResourceId())
            ->setPaypalOrderId($webhookEventEntity->getPaypalOrderId())
            ->setStatus($webhookEventEntity->getStatus())
            ->setErrorMessage($webhookEventEntity->getErrorMessage());
    }

    /**
     * @param array<string> $issues
     */
    protected function buildErrorMessage(?string $message, array $issues): ?string
    {
        $parts = array_filter(array_merge([$message], $issues), fn (?string $part): bool => $part !== null && $part !== '');

        return $parts === [] ? null : implode(' | ', $parts);
    }
}
