<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use Generated\Shared\Transfer\PaypalVoidRequestTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapperInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface;

class AuthorizationVoider implements AuthorizationVoiderInterface
{
    public const string ERROR_NAME_AUTHORIZATION_NOT_FOUND = 'AUTHORIZATION_NOT_FOUND';

    protected const string REQUEST_ID_PATTERN = 'void-authorization-%s';

    public function __construct(
        protected PaypalApiInterface $paypalApi,
        protected PaypalRepositoryInterface $paypalRepository,
        protected PaymentTransactionMapperInterface $paymentTransactionMapper,
        protected PaymentWriterInterface $paymentWriter,
    ) {
    }

    public function voidAuthorization(PaypalPaymentCriteriaTransfer $paypalPaymentCriteriaTransfer): PaypalTransactionResponseTransfer
    {
        $paypalPaymentTransfer = $this->paypalRepository->findPayment($paypalPaymentCriteriaTransfer);

        if ($paypalPaymentTransfer === null || $paypalPaymentTransfer->getAuthorizationId() === null) {
            return (new PaypalTransactionResponseTransfer())
                ->setIsSuccessful(false)
                ->setError((new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_AUTHORIZATION_NOT_FOUND));
        }

        if ($paypalPaymentTransfer->getStatus() === PaypalConfig::PAYMENT_STATUS_VOIDED) {
            return (new PaypalTransactionResponseTransfer())
                ->setIsSuccessful(true)
                ->setId($paypalPaymentTransfer->getAuthorizationId());
        }

        $paypalVoidRequestTransfer = (new PaypalVoidRequestTransfer())
            ->setAuthorizationId($paypalPaymentTransfer->getAuthorizationIdOrFail())
            ->setRequestId(sprintf(static::REQUEST_ID_PATTERN, $paypalPaymentTransfer->getAuthorizationIdOrFail()));

        $paypalTransactionResponseTransfer = $this->paypalApi->voidAuthorization($paypalVoidRequestTransfer);

        if ($paypalTransactionResponseTransfer->getIsSuccessful()) {
            $paypalPaymentTransfer->setStatus(PaypalConfig::PAYMENT_STATUS_VOIDED);
        }

        $this->paymentWriter->savePayment(
            $paypalPaymentTransfer,
            $this->paymentTransactionMapper->mapPaypalTransactionResponseTransferToPaypalPaymentTransactionTransfer(
                $paypalTransactionResponseTransfer,
                (new PaypalPaymentTransactionTransfer())
                    ->setType(PaypalConfig::TRANSACTION_TYPE_VOID)
                    ->setRequestId($paypalVoidRequestTransfer->getRequestId()),
            ),
        );

        return $paypalTransactionResponseTransfer;
    }
}
