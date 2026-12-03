<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Order\Mapper;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\PaypalAddressTransfer;

interface PaypalAddressMapperInterface
{
    public function mapAddressTransferToPaypalAddressTransfer(
        AddressTransfer $addressTransfer,
        PaypalAddressTransfer $paypalAddressTransfer,
    ): PaypalAddressTransfer;

    public function mapAddressTransferToFullName(AddressTransfer $addressTransfer): ?string;
}
