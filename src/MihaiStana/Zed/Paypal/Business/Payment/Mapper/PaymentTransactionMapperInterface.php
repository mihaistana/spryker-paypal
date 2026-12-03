<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment\Mapper;

use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;

interface PaymentTransactionMapperInterface
{
    public function mapPaypalOrderResponseTransferToPaypalPaymentTransactionTransfer(
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
        PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer,
    ): PaypalPaymentTransactionTransfer;

    public function mapPaypalTransactionResponseTransferToPaypalPaymentTransactionTransfer(
        PaypalTransactionResponseTransfer $paypalTransactionResponseTransfer,
        PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer,
    ): PaypalPaymentTransactionTransfer;
}
