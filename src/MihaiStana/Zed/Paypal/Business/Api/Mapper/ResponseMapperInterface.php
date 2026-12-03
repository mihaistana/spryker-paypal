<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Mapper;

use Generated\Shared\Transfer\PaypalApiResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;

interface ResponseMapperInterface
{
    public function mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
        PaypalApiResponseTransfer $paypalApiResponseTransfer,
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
    ): PaypalOrderResponseTransfer;

    public function mapPaypalApiResponseTransferToPaypalTransactionResponseTransfer(
        PaypalApiResponseTransfer $paypalApiResponseTransfer,
        PaypalTransactionResponseTransfer $paypalTransactionResponseTransfer,
    ): PaypalTransactionResponseTransfer;
}
