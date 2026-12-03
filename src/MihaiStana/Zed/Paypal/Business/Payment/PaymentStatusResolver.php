<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * @link https://developer.paypal.com/docs/api/orders/v2/#orders_get
 */
class PaymentStatusResolver implements PaymentStatusResolverInterface
{
    /**
     * @var array<string, string>
     */
    protected const array CAPTURE_STATUS_MAP = [
        'COMPLETED' => PaypalConfig::PAYMENT_STATUS_CAPTURED,
        'PENDING' => PaypalConfig::PAYMENT_STATUS_CAPTURE_PENDING,
        'DECLINED' => PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED,
        'FAILED' => PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED,
    ];

    /**
     * @var array<string, string>
     */
    protected const array AUTHORIZATION_STATUS_MAP = [
        'CREATED' => PaypalConfig::PAYMENT_STATUS_AUTHORIZED,
        'PENDING' => PaypalConfig::PAYMENT_STATUS_AUTHORIZATION_PENDING,
        'CAPTURED' => PaypalConfig::PAYMENT_STATUS_CAPTURED,
        'PARTIALLY_CAPTURED' => PaypalConfig::PAYMENT_STATUS_CAPTURED,
        'DENIED' => PaypalConfig::PAYMENT_STATUS_AUTHORIZATION_FAILED,
        'EXPIRED' => PaypalConfig::PAYMENT_STATUS_AUTHORIZATION_FAILED,
        'VOIDED' => PaypalConfig::PAYMENT_STATUS_VOIDED,
    ];

    /**
     * @var array<string, string>
     */
    protected const array ORDER_STATUS_MAP = [
        'APPROVED' => PaypalConfig::PAYMENT_STATUS_APPROVED,
        'VOIDED' => PaypalConfig::PAYMENT_STATUS_VOIDED,
    ];

    /**
     * Refunds are tracked by this module, PayPal's capture status must not overwrite them.
     *
     * @var list<string>
     */
    protected const array STICKY_STATUSES = [
        PaypalConfig::PAYMENT_STATUS_REFUNDED,
        PaypalConfig::PAYMENT_STATUS_PARTIALLY_REFUNDED,
    ];

    public function resolveStatus(PaypalOrderResponseTransfer $paypalOrderResponseTransfer, string $currentStatus): string
    {
        if (in_array($currentStatus, static::STICKY_STATUSES, true)) {
            return $currentStatus;
        }

        if ($paypalOrderResponseTransfer->getCaptureStatus() !== null) {
            return $this->resolveCaptureStatus($paypalOrderResponseTransfer->getCaptureStatus(), $currentStatus);
        }

        if ($paypalOrderResponseTransfer->getAuthorizationStatus() !== null) {
            return static::AUTHORIZATION_STATUS_MAP[$paypalOrderResponseTransfer->getAuthorizationStatus()] ?? $currentStatus;
        }

        // `new` express payments wait for their amount update and failed payments are cancelled by the OMS:
        // an approved PayPal order must not make them capturable again.
        if (!in_array($currentStatus, PaypalConfig::PAYMENT_STATUSES_COMPLETABLE, true)) {
            return $currentStatus;
        }

        return static::ORDER_STATUS_MAP[(string)$paypalOrderResponseTransfer->getStatus()] ?? $currentStatus;
    }

    public function resolveCaptureStatus(?string $paypalCaptureStatus, string $currentStatus): string
    {
        if (in_array($currentStatus, static::STICKY_STATUSES, true)) {
            return $currentStatus;
        }

        return static::CAPTURE_STATUS_MAP[(string)$paypalCaptureStatus] ?? $currentStatus;
    }
}
