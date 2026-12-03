<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig as SharedPaypalConfig;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapperInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;

class PaypalOrderCompleter implements PaypalOrderCompleterInterface
{
    public const string ERROR_NAME_PAYMENT_NOT_FOUND = 'PAYMENT_NOT_FOUND';

    public const string ERROR_NAME_PAYMENT_FAILED = 'PAYMENT_FAILED';

    protected const string REQUEST_ID_PATTERN = '%s-order-%s';

    protected const int HTTP_STATUS_UNPROCESSABLE_ENTITY = 422;

    /**
     * @var list<string>
     */
    protected const array ALREADY_COMPLETED_ISSUES = ['ORDER_ALREADY_CAPTURED', 'ORDER_ALREADY_AUTHORIZED'];

    /**
     * Errors the buyer can resolve by approving the order again with another funding source.
     *
     * @var list<string>
     */
    protected const array RECOVERABLE_ISSUES = ['INSTRUMENT_DECLINED', 'ORDER_NOT_APPROVED', 'PAYER_ACTION_REQUIRED'];

    public function __construct(
        protected PaypalApiInterface $paypalApi,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaypalPaymentExpanderInterface $paypalPaymentExpander,
        protected PaymentTransactionMapperInterface $paymentTransactionMapper,
        protected PaymentWriterInterface $paymentWriter,
    ) {
    }

    public function completeOrder(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalOrderResponseTransfer
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment($paypalPaymentCriteriaTransfer);

        if ($paypalPaymentTransfer === null || $paypalPaymentTransfer->getPaypalOrderId() === null) {
            return (new PaypalOrderResponseTransfer())
                ->setIsSuccessful(false)
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_PAYMENT_NOT_FOUND));
        }

        if (in_array($paypalPaymentTransfer->getStatus(), PaypalConfig::PAYMENT_STATUSES_COMPLETED, true)) {
            return $this->createResponseFromPayment($paypalPaymentTransfer);
        }

        // Failed payments are cancelled by the OMS and `new` express payments were never updated to the
        // final amount: never charge them.
        if (!in_array($paypalPaymentTransfer->getStatus(), PaypalConfig::PAYMENT_STATUSES_COMPLETABLE, true)) {
            return (new PaypalOrderResponseTransfer())
                ->setIsSuccessful(false)
                ->setIsRecoverable(false)
                ->setOrderReference($paypalPaymentTransfer->getOrderReference())
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_PAYMENT_FAILED));
        }

        $isAuthorizeIntent = $paypalPaymentTransfer->getIntent() === SharedPaypalConfig::PAYMENT_INTENT_AUTHORIZE;
        $paypalOrderActionRequestTransfer = (new PaypalOrderActionRequestTransfer())
            ->setPaypalOrderId($paypalPaymentTransfer->getPaypalOrderIdOrFail())
            ->setRequestId(sprintf(static::REQUEST_ID_PATTERN, strtolower($paypalPaymentTransfer->getIntentOrFail()), $paypalPaymentTransfer->getPaypalOrderIdOrFail()));

        $paypalOrderResponseTransfer = $isAuthorizeIntent
            ? $this->paypalApi->authorizeOrder($paypalOrderActionRequestTransfer)
            : $this->paypalApi->captureOrder($paypalOrderActionRequestTransfer);

        if (!$paypalOrderResponseTransfer->getIsSuccessful() && $this->hasIssue($paypalOrderResponseTransfer->getError(), static::ALREADY_COMPLETED_ISSUES)) {
            $paypalOrderResponseTransfer = $this->paypalApi->getOrder($paypalOrderActionRequestTransfer);
        }

        $paypalPaymentTransfer = $this->applyResponse($paypalPaymentTransfer, $paypalOrderResponseTransfer, $isAuthorizeIntent);

        $this->paymentWriter->savePayment(
            $paypalPaymentTransfer,
            $this->paymentTransactionMapper->mapPaypalOrderResponseTransferToPaypalPaymentTransactionTransfer(
                $paypalOrderResponseTransfer,
                (new PaypalPaymentTransactionTransfer())
                    ->setType($isAuthorizeIntent ? PaypalConfig::TRANSACTION_TYPE_AUTHORIZE : PaypalConfig::TRANSACTION_TYPE_CAPTURE)
                    ->setRequestId($paypalOrderActionRequestTransfer->getRequestId())
                    ->setAmount($paypalPaymentTransfer->getAmount())
                    ->setCurrencyCode($paypalPaymentTransfer->getCurrencyCode()),
            ),
        );

        return $paypalOrderResponseTransfer
            ->setIsRecoverable(!$paypalOrderResponseTransfer->getIsSuccessful() && $this->hasIssue($paypalOrderResponseTransfer->getError(), static::RECOVERABLE_ISSUES))
            ->setOrderReference($paypalPaymentTransfer->getOrderReference())
            ->setApproveUrl($paypalOrderResponseTransfer->getApproveUrl() ?? $paypalPaymentTransfer->getApproveUrl());
    }

    protected function applyResponse(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
        bool $isAuthorizeIntent,
    ): PaypalPaymentTransfer {
        if ($paypalOrderResponseTransfer->getIsSuccessful()) {
            return $this->paypalPaymentExpander->expandWithPaypalOrderResponse($paypalPaymentTransfer, $paypalOrderResponseTransfer);
        }

        if (!$this->isFinalError($paypalOrderResponseTransfer->getError())) {
            return $paypalPaymentTransfer;
        }

        return $paypalPaymentTransfer->setStatus(
            $isAuthorizeIntent ? PaypalConfig::PAYMENT_STATUS_AUTHORIZATION_FAILED : PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED,
        );
    }

    protected function isFinalError(?PaypalApiErrorTransfer $paypalApiErrorTransfer): bool
    {
        if ($paypalApiErrorTransfer === null || $paypalApiErrorTransfer->getHttpStatusCode() !== static::HTTP_STATUS_UNPROCESSABLE_ENTITY) {
            return false;
        }

        return !$this->hasIssue($paypalApiErrorTransfer, static::RECOVERABLE_ISSUES);
    }

    /**
     * @param list<string> $issueNames
     */
    protected function hasIssue(?PaypalApiErrorTransfer $paypalApiErrorTransfer, array $issueNames): bool
    {
        if ($paypalApiErrorTransfer === null) {
            return false;
        }

        foreach ($paypalApiErrorTransfer->getIssues() as $issue) {
            $issueName = strtok($issue, ' ');

            if (in_array($issueName, $issueNames, true)) {
                return true;
            }
        }

        return false;
    }

    protected function createResponseFromPayment(PaypalPaymentTransfer $paypalPaymentTransfer): PaypalOrderResponseTransfer
    {
        return (new PaypalOrderResponseTransfer())
            ->setIsSuccessful(true)
            ->setPaypalOrderId($paypalPaymentTransfer->getPaypalOrderId())
            ->setStatus($paypalPaymentTransfer->getPaypalOrderStatus())
            ->setAuthorizationId($paypalPaymentTransfer->getAuthorizationId())
            ->setCaptureId($paypalPaymentTransfer->getCaptureId())
            ->setPayerId($paypalPaymentTransfer->getPayerId())
            ->setOrderReference($paypalPaymentTransfer->getOrderReference())
            ->setApproveUrl($paypalPaymentTransfer->getApproveUrl());
    }
}
