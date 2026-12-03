<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentRequestTransfer;
use Generated\Shared\Transfer\UpdateOrderPaymentResponseTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig as SharedPaypalConfig;
use MihaiStana\Zed\Paypal\PaypalConfig;

class OrderPaymentUpdater implements OrderPaymentUpdaterInterface
{
    public const string PAYMENT_STATUS_COMPLETED = SharedPaypalConfig::PAYMENT_CONFIRMATION_STATUS_COMPLETED;

    public const string PAYMENT_STATUS_DECLINED = SharedPaypalConfig::PAYMENT_CONFIRMATION_STATUS_DECLINED;

    public const string PAYMENT_STATUS_FAILED = SharedPaypalConfig::PAYMENT_CONFIRMATION_STATUS_FAILED;

    protected const string KEY_PAYMENT_STATUS = 'paymentStatus';

    protected const string KEY_ORDER_REFERENCE = 'orderReference';

    protected const string KEY_APPROVE_URL = 'approveUrl';

    protected const string KEY_ERROR_NAME = 'errorName';

    public function __construct(
        protected PaypalOrderCompleterInterface $paypalOrderCompleter,
        protected PaypalConfig $paypalConfig,
    ) {
    }

    public function isApplicable(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): bool
    {
        if ((string)$updateOrderPaymentRequestTransfer->getPaymentIdentifier() === '') {
            return false;
        }

        $dataPayload = $updateOrderPaymentRequestTransfer->getDataPayload();

        if ($this->isPaypalProvider($dataPayload)) {
            return true;
        }

        foreach ($dataPayload as $dataPayloadEntry) {
            if (is_array($dataPayloadEntry) && $this->isPaypalProvider($dataPayloadEntry)) {
                return true;
            }
        }

        return false;
    }

    public function updateOrderPayment(UpdateOrderPaymentRequestTransfer $updateOrderPaymentRequestTransfer): UpdateOrderPaymentResponseTransfer
    {
        $paypalOrderId = $updateOrderPaymentRequestTransfer->getPaymentIdentifierOrFail();
        $paypalOrderResponseTransfer = $this->paypalOrderCompleter->completeOrder(
            (new PaypalPaymentCriteriaTransfer())->setPaypalOrderId($paypalOrderId),
        );

        $updateOrderPaymentResponseTransfer = (new UpdateOrderPaymentResponseTransfer())->setPaymentIdentifier($paypalOrderId);

        if ($paypalOrderResponseTransfer->getError()?->getName() === PaypalOrderCompleter::ERROR_NAME_PAYMENT_NOT_FOUND) {
            return $updateOrderPaymentResponseTransfer->setIsSuccessful(false);
        }

        return $updateOrderPaymentResponseTransfer
            ->setIsSuccessful(true)
            ->setDataPayload($this->buildDataPayload($paypalOrderResponseTransfer));
    }

    /**
     * @return array<string, string|null>
     */
    protected function buildDataPayload(PaypalOrderResponseTransfer $paypalOrderResponseTransfer): array
    {
        $dataPayload = [
            $this->paypalConfig->getOrderPaymentProviderKey() => SharedPaypalConfig::PAYMENT_PROVIDER_NAME,
            static::KEY_ORDER_REFERENCE => $paypalOrderResponseTransfer->getOrderReference(),
        ];

        if ($paypalOrderResponseTransfer->getIsSuccessful()) {
            return $dataPayload + [static::KEY_PAYMENT_STATUS => static::PAYMENT_STATUS_COMPLETED];
        }

        if ($paypalOrderResponseTransfer->getIsRecoverable() && $paypalOrderResponseTransfer->getApproveUrl() !== null) {
            return $dataPayload + [
                static::KEY_PAYMENT_STATUS => static::PAYMENT_STATUS_DECLINED,
                static::KEY_APPROVE_URL => $paypalOrderResponseTransfer->getApproveUrl(),
            ];
        }

        return $dataPayload + [
            static::KEY_PAYMENT_STATUS => static::PAYMENT_STATUS_FAILED,
            static::KEY_ERROR_NAME => $paypalOrderResponseTransfer->getError()?->getName(),
        ];
    }

    /**
     * @param array<mixed> $data
     */
    protected function isPaypalProvider(array $data): bool
    {
        $provider = $data[$this->paypalConfig->getOrderPaymentProviderKey()] ?? null;

        return is_string($provider) && strcasecmp($provider, SharedPaypalConfig::PAYMENT_PROVIDER_NAME) === 0;
    }
}
