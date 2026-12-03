<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Mapper;

interface AmountFormatterInterface
{
    /**
     * Specification:
     * - Converts an amount in minor units (Spryker integer) to the decimal string PayPal expects.
     * - Example: 1234 with 2 fraction digits becomes "12.34"; 1234 with 0 fraction digits becomes "1234".
     */
    public function format(int $amount, ?int $fractionDigits): string;
}
