<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Zed\Paypal\PaypalConfig;

class PaypalPaymentExpander implements PaypalPaymentExpanderInterface
{
    public function __construct(protected PaymentStatusResolverInterface $paymentStatusResolver)
    {
    }

    public function expandWithPaypalOrderResponse(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
    ): PaypalPaymentTransfer {
        $status = $this->paymentStatusResolver->resolveStatus($paypalOrderResponseTransfer, $paypalPaymentTransfer->getStatusOrFail());

        $paypalPaymentTransfer
            ->setStatus($status)
            ->setPaypalOrderId($paypalOrderResponseTransfer->getPaypalOrderId() ?? $paypalPaymentTransfer->getPaypalOrderId())
            ->setPaypalOrderStatus($paypalOrderResponseTransfer->getStatus() ?? $paypalPaymentTransfer->getPaypalOrderStatus())
            ->setAuthorizationId($paypalOrderResponseTransfer->getAuthorizationId() ?? $paypalPaymentTransfer->getAuthorizationId())
            ->setCaptureId($paypalOrderResponseTransfer->getCaptureId() ?? $paypalPaymentTransfer->getCaptureId())
            ->setPayerId($paypalOrderResponseTransfer->getPayerId() ?? $paypalPaymentTransfer->getPayerId());

        if ($status === PaypalConfig::PAYMENT_STATUS_CAPTURED && !$paypalPaymentTransfer->getAmountCaptured()) {
            $paypalPaymentTransfer->setAmountCaptured($paypalPaymentTransfer->getAmount());
        }

        return $paypalPaymentTransfer;
    }
}
