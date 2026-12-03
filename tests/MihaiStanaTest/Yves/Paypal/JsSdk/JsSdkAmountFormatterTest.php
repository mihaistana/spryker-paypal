<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Yves\Paypal\JsSdk;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CurrencyTransfer;
use MihaiStana\Yves\Paypal\JsSdk\JsSdkAmountFormatter;
use Spryker\Client\Currency\CurrencyClientInterface;

/**
 * @group MihaiStanaTest
 * @group Yves
 * @group Paypal
 * @group JsSdk
 * @group JsSdkAmountFormatterTest
 */
class JsSdkAmountFormatterTest extends Unit
{
    /**
     * @dataProvider amountDataProvider
     */
    public function testFormatUsesFractionDigitsOfCurrentCurrency(int $amount, ?int $fractionDigits, string $expected): void
    {
        // Arrange
        $currencyClientMock = $this->createMock(CurrencyClientInterface::class);
        $currencyClientMock->method('getCurrent')->willReturn((new CurrencyTransfer())->setCode('XXX')->setFractionDigits($fractionDigits));

        // Act
        $formattedAmount = (new JsSdkAmountFormatter($currencyClientMock))->format($amount);

        // Assert
        $this->assertSame($expected, $formattedAmount);
    }

    /**
     * @return array<string, array{int, int|null, string}>
     */
    public function amountDataProvider(): array
    {
        return [
            'euro' => [2590, 2, '25.90'],
            'large euro amount' => [123456789, 2, '1234567.89'],
            'yen' => [1500, 0, '1500'],
            'unknown fraction digits' => [5, null, '0.05'],
        ];
    }
}
