<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Api\Mapper;

use Codeception\Test\Unit;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\AmountFormatter;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Api
 * @group Mapper
 * @group AmountFormatterTest
 */
class AmountFormatterTest extends Unit
{
    /**
     * @dataProvider formatDataProvider
     */
    public function testFormatConvertsMinorUnitsToDecimalString(int $amount, ?int $fractionDigits, string $expected): void
    {
        $this->assertSame($expected, (new AmountFormatter())->format($amount, $fractionDigits));
    }

    /**
     * @return array<string, array{int, int|null, string}>
     */
    public function formatDataProvider(): array
    {
        return [
            'two digits' => [1234, 2, '12.34'],
            'leading zero cents' => [1205, 2, '12.05'],
            'below one unit' => [5, 2, '0.05'],
            'zero' => [0, 2, '0.00'],
            'default fraction digits' => [999, null, '9.99'],
            'zero decimal currency' => [1234, 0, '1234'],
            'three digits' => [12345, 3, '12.345'],
            'negative' => [-150, 2, '-1.50'],
        ];
    }
}
