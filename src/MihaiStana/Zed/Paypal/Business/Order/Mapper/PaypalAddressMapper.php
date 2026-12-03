<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Order\Mapper;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\PaypalAddressTransfer;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * Spryker stores street and house number in `address1` and `address2`, and additions in `address3`.
 * Override `buildAddressLine1()` / `buildAddressLine2()` on project level for other conventions.
 */
class PaypalAddressMapper implements PaypalAddressMapperInterface
{
    public function __construct(protected PaypalConfig $paypalConfig)
    {
    }

    public function mapAddressTransferToPaypalAddressTransfer(
        AddressTransfer $addressTransfer,
        PaypalAddressTransfer $paypalAddressTransfer,
    ): PaypalAddressTransfer {
        return $paypalAddressTransfer
            ->setAddressLine1($this->truncate($this->buildAddressLine1($addressTransfer)))
            ->setAddressLine2($this->truncate($this->buildAddressLine2($addressTransfer)))
            ->setCity($addressTransfer->getCity())
            ->setRegion($addressTransfer->getRegion())
            ->setPostalCode($addressTransfer->getZipCode())
            ->setCountryCode($addressTransfer->getIso2Code() !== null ? strtoupper($addressTransfer->getIso2Code()) : null);
    }

    public function mapAddressTransferToFullName(AddressTransfer $addressTransfer): ?string
    {
        $fullName = trim(sprintf('%s %s', $addressTransfer->getFirstName(), $addressTransfer->getLastName()));

        return $fullName === '' ? null : $this->truncate($fullName);
    }

    protected function buildAddressLine1(AddressTransfer $addressTransfer): ?string
    {
        $addressLine = trim(sprintf('%s %s', $addressTransfer->getAddress1(), $addressTransfer->getAddress2()));

        return $addressLine === '' ? null : $addressLine;
    }

    protected function buildAddressLine2(AddressTransfer $addressTransfer): ?string
    {
        $addressLine = trim((string)$addressTransfer->getAddress3());

        return $addressLine === '' ? null : $addressLine;
    }

    protected function truncate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr($value, 0, $this->paypalConfig->getAddressLineMaxLength());
    }
}
