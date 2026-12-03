<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express\Mapper;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;

/**
 * Projects with other address conventions replace the implementation in `PaypalBusinessFactory::createPaypalExpressAddressMapper()`.
 */
interface PaypalExpressAddressMapperInterface
{
    /**
     * Specification:
     * - Maps the shipping address the buyer selected on PayPal to a Spryker address.
     * - Splits the house number off `address_line_1` into `address2` (`Unter den Linden 1` → `Unter den Linden`, `1`);
     *   a leading number is supported too (`10 Downing Street`). Lines without a number stay in `address1`.
     * - `address_line_2` goes to `address3`. The name comes from the shipping name, falling back to the payer name.
     */
    public function mapPaypalOrderResponseTransferToAddressTransfer(
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
        AddressTransfer $addressTransfer,
    ): AddressTransfer;
}
