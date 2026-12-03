<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\JsSdk;

use Spryker\Client\Currency\CurrencyClientInterface;

class JsSdkAmountFormatter implements JsSdkAmountFormatterInterface
{
    protected const int DEFAULT_FRACTION_DIGITS = 2;

    public function __construct(protected CurrencyClientInterface $currencyClient)
    {
    }

    public function format(int $amount): string
    {
        $fractionDigits = $this->currencyClient->getCurrent()->getFractionDigits() ?? static::DEFAULT_FRACTION_DIGITS;

        return number_format($amount / 10 ** $fractionDigits, $fractionDigits, '.', '');
    }
}
