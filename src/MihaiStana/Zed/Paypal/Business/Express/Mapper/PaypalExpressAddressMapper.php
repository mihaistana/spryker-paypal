<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express\Mapper;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\PaypalAddressTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use MihaiStana\Zed\Paypal\PaypalConfig;

class PaypalExpressAddressMapper implements PaypalExpressAddressMapperInterface
{
    protected const string PATTERN_TRAILING_HOUSE_NUMBER = '/^(?<street>.+?)[\s,]+(?<number>\d+(?:\s?[a-zA-Z])?(?:\s*[-\/]\s*\d+(?:\s?[a-zA-Z])?)?)$/u';

    protected const string PATTERN_LEADING_HOUSE_NUMBER = '/^(?<number>\d+(?:\s?[a-zA-Z])?(?:\s*[-\/]\s*\d+(?:\s?[a-zA-Z])?)?)[\s,]+(?<street>.+)$/u';

    public function __construct(protected PaypalConfig $paypalConfig)
    {
    }

    public function mapPaypalOrderResponseTransferToAddressTransfer(
        PaypalOrderResponseTransfer $paypalOrderResponseTransfer,
        AddressTransfer $addressTransfer,
    ): AddressTransfer {
        $paypalAddressTransfer = $paypalOrderResponseTransfer->getShippingAddressOrFail();
        [$street, $houseNumber] = $this->splitStreet((string)$paypalAddressTransfer->getAddressLine1());
        [$firstName, $lastName] = $this->resolveName($paypalOrderResponseTransfer);

        return $addressTransfer
            ->setSalutation($this->paypalConfig->getExpressSalutation())
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($paypalOrderResponseTransfer->getPayerEmail())
            ->setPhone($paypalOrderResponseTransfer->getPayerPhone())
            ->setAddress1($street)
            ->setAddress2($houseNumber)
            ->setAddress3($this->nullIfEmpty($paypalAddressTransfer->getAddressLine2()))
            ->setZipCode($paypalAddressTransfer->getPostalCode())
            ->setCity($paypalAddressTransfer->getCity())
            ->setRegion($this->nullIfEmpty($paypalAddressTransfer->getRegion()))
            ->setIso2Code($this->getCountryCode($paypalAddressTransfer));
    }

    /**
     * @return array{string, string|null} Street and house number.
     */
    protected function splitStreet(string $addressLine): array
    {
        $addressLine = trim($addressLine);

        foreach ([static::PATTERN_TRAILING_HOUSE_NUMBER, static::PATTERN_LEADING_HOUSE_NUMBER] as $pattern) {
            if (preg_match($pattern, $addressLine, $matches) === 1) {
                return [trim($matches['street'], " \t,"), trim($matches['number'])];
            }
        }

        return [$addressLine, null];
    }

    /**
     * @return array{string, string} First name and last name.
     */
    protected function resolveName(PaypalOrderResponseTransfer $paypalOrderResponseTransfer): array
    {
        $fullName = trim((string)$paypalOrderResponseTransfer->getShippingFullName());
        $payerGivenName = trim((string)$paypalOrderResponseTransfer->getPayerGivenName());
        $payerSurname = trim((string)$paypalOrderResponseTransfer->getPayerSurname());

        if ($fullName === '') {
            return [$payerGivenName, $payerSurname];
        }

        $lastSpacePosition = mb_strrpos($fullName, ' ');

        if ($lastSpacePosition === false) {
            return [$payerGivenName !== '' ? $payerGivenName : $fullName, $fullName];
        }

        return [trim(mb_substr($fullName, 0, $lastSpacePosition)), trim(mb_substr($fullName, $lastSpacePosition + 1))];
    }

    protected function getCountryCode(PaypalAddressTransfer $paypalAddressTransfer): ?string
    {
        $countryCode = $paypalAddressTransfer->getCountryCode();

        return $countryCode === null ? null : strtoupper($countryCode);
    }

    protected function nullIfEmpty(?string $value): ?string
    {
        $value = trim((string)$value);

        return $value === '' ? null : $value;
    }
}
