<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;

interface PaymentStatusResolverInterface
{
    /**
     * Specification:
     * - Derives the module payment status from a PayPal order representation.
     * - Capture state wins over authorization state, which wins over order state.
     * - Returns the current status when PayPal reports nothing that changes it.
     */
    public function resolveStatus(PaypalOrderResponseTransfer $paypalOrderResponseTransfer, string $currentStatus): string;

    public function resolveCaptureStatus(?string $paypalCaptureStatus, string $currentStatus): string;
}
