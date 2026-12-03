<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalCaptureRequestTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapperInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;

class AuthorizationCapturer implements AuthorizationCapturerInterface
{
    public const string ERROR_NAME_AUTHORIZATION_NOT_FOUND = 'AUTHORIZATION_NOT_FOUND';

    protected const string REQUEST_ID_PATTERN = 'capture-authorization-%s';

    protected const int HTTP_STATUS_UNPROCESSABLE_ENTITY = 422;

    /**
     * @var list<string>
     */
    protected const array ALREADY_CAPTURED_STATUSES = [
        PaypalConfig::PAYMENT_STATUS_CAPTURED,
        PaypalConfig::PAYMENT_STATUS_CAPTURE_PENDING,
        PaypalConfig::PAYMENT_STATUS_REFUNDED,
        PaypalConfig::PAYMENT_STATUS_PARTIALLY_REFUNDED,
    ];

    public function __construct(
        protected PaypalApiInterface $paypalApi,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaymentStatusResolverInterface $paymentStatusResolver,
        protected PaymentTransactionMapperInterface $paymentTransactionMapper,
        protected PaymentWriterInterface $paymentWriter,
    ) {
    }

    public function captureAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment($paypalPaymentCriteriaTransfer);

        if ($paypalPaymentTransfer === null || $paypalPaymentTransfer->getAuthorizationId() === null) {
            return (new PaypalTransactionResponseTransfer())
                ->setIsSuccessful(false)
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_AUTHORIZATION_NOT_FOUND));
        }

        if (in_array($paypalPaymentTransfer->getStatus(), static::ALREADY_CAPTURED_STATUSES, true)) {
            return (new PaypalTransactionResponseTransfer())
                ->setIsSuccessful(true)
                ->setId($paypalPaymentTransfer->getCaptureId());
        }

        $paypalCaptureRequestTransfer = (new PaypalCaptureRequestTransfer())
            ->setAuthorizationId($paypalPaymentTransfer->getAuthorizationIdOrFail())
            ->setInvoiceId($paypalPaymentTransfer->getOrderReference())
            ->setIsFinalCapture(true)
            ->setRequestId(sprintf(static::REQUEST_ID_PATTERN, $paypalPaymentTransfer->getAuthorizationIdOrFail()));

        $paypalTransactionResponseTransfer = $this->paypalApi->captureAuthorization($paypalCaptureRequestTransfer);
        $paypalPaymentTransfer = $this->applyResponse($paypalPaymentTransfer, $paypalTransactionResponseTransfer);

        $this->paymentWriter->savePayment(
            $paypalPaymentTransfer,
            $this->paymentTransactionMapper->mapPaypalTransactionResponseTransferToPaypalPaymentTransactionTransfer(
                $paypalTransactionResponseTransfer,
                (new PaypalPaymentTransactionTransfer())
                    ->setType(PaypalConfig::TRANSACTION_TYPE_CAPTURE)
                    ->setRequestId($paypalCaptureRequestTransfer->getRequestId())
                    ->setAmount($paypalPaymentTransfer->getAmount())
                    ->setCurrencyCode($paypalPaymentTransfer->getCurrencyCode()),
            ),
        );

        return $paypalTransactionResponseTransfer;
    }

    protected function applyResponse(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        PaypalTransactionResponseTransfer $paypalTransactionResponseTransfer,
    ): PaypalPaymentTransfer {
        if (!$paypalTransactionResponseTransfer->getIsSuccessful()) {
            $httpStatusCode = $paypalTransactionResponseTransfer->getError()?->getHttpStatusCode();

            return $httpStatusCode === static::HTTP_STATUS_UNPROCESSABLE_ENTITY
                ? $paypalPaymentTransfer->setStatus(PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED)
                : $paypalPaymentTransfer;
        }

        $status = $this->paymentStatusResolver->resolveCaptureStatus(
            $paypalTransactionResponseTransfer->getStatus(),
            $paypalPaymentTransfer->getStatusOrFail(),
        );

        $paypalPaymentTransfer
            ->setStatus($status)
            ->setCaptureId($paypalTransactionResponseTransfer->getId());

        if ($status === PaypalConfig::PAYMENT_STATUS_CAPTURED) {
            $paypalPaymentTransfer->setAmountCaptured($paypalPaymentTransfer->getAmount());
        }

        return $paypalPaymentTransfer;
    }
}
