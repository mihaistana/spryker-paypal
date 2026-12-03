<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Api\Logger;

use Codeception\Test\Unit;
use MihaiStana\Zed\Paypal\Business\Api\Logger\SensitiveDataMasker;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Api
 * @group Logger
 * @group SensitiveDataMaskerTest
 */
class SensitiveDataMaskerTest extends Unit
{
    public function testMaskReplacesSensitiveValuesRecursively(): void
    {
        // Arrange
        $sensitiveDataMasker = new SensitiveDataMasker(['token', 'secret', 'email']);
        $data = [
            'access_token' => 'A21AA',
            'intent' => 'CAPTURE',
            'payer' => [
                'email_address' => 'buyer@example.com',
                'payer_id' => 'PAYER1',
            ],
            'Client-Secret' => 'xyz',
        ];

        // Act
        $maskedData = $sensitiveDataMasker->mask($data);

        // Assert
        $this->assertSame('***', $maskedData['access_token']);
        $this->assertSame('CAPTURE', $maskedData['intent']);
        $this->assertSame('***', $maskedData['payer']['email_address']);
        $this->assertSame('PAYER1', $maskedData['payer']['payer_id']);
        $this->assertSame('***', $maskedData['Client-Secret']);
    }

    public function testMaskKeepsListsIntact(): void
    {
        // Arrange
        $sensitiveDataMasker = new SensitiveDataMasker(['token']);

        // Act
        $maskedData = $sensitiveDataMasker->mask(['items' => [['name' => 'A'], ['name' => 'B']]]);

        // Assert
        $this->assertSame(['items' => [['name' => 'A'], ['name' => 'B']]], $maskedData);
    }
}
