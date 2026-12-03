<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Mapper;

class AmountFormatter implements AmountFormatterInterface
{
    protected const int DEFAULT_FRACTION_DIGITS = 2;

    public function format(int $amount, ?int $fractionDigits): string
    {
        $fractionDigits ??= static::DEFAULT_FRACTION_DIGITS;
        $sign = $amount < 0 ? '-' : '';
        $absoluteAmount = abs($amount);

        if ($fractionDigits <= 0) {
            return sprintf('%s%d', $sign, $absoluteAmount);
        }

        $divisor = 10 ** $fractionDigits;

        return sprintf(
            '%s%d.%s',
            $sign,
            intdiv($absoluteAmount, $divisor),
            str_pad((string)($absoluteAmount % $divisor), $fractionDigits, '0', STR_PAD_LEFT),
        );
    }
}
