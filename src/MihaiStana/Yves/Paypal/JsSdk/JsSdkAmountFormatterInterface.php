<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\JsSdk;

interface JsSdkAmountFormatterInterface
{
    /**
     * Specification:
     * - Formats an amount in minor units (cents) as decimal string in the current currency, e.g. `2590` → `25.90`.
     */
    public function format(int $amount): string;
}
