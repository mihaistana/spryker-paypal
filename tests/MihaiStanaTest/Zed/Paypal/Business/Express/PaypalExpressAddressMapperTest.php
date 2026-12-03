<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Express;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\PaypalAddressTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use MihaiStana\Zed\Paypal\Business\Express\Mapper\PaypalExpressAddressMapper;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Express
 * @group PaypalExpressAddressMapperTest
 */
class PaypalExpressAddressMapperTest extends Unit
{
    /**
     * @dataProvider streetDataProvider
     */
    public function testMapSplitsHouseNumberOffTheStreet(string $addressLine, string $expectedStreet, ?string $expectedHouseNumber): void
    {
        // Act
        $addressTransfer = $this->map($this->createResponse($addressLine, 'Jane Doe'));

        // Assert
        $this->assertSame($expectedStreet, $addressTransfer->getAddress1());
        $this->assertSame($expectedHouseNumber, $addressTransfer->getAddress2());
    }

    /**
     * @return array<string, array{string, string, string|null}>
     */
    public function streetDataProvider(): array
    {
        return [
            'german street' => ['Unter den Linden 1', 'Unter den Linden', '1'],
            'number with letter' => ['Musterstr. 12a', 'Musterstr.', '12a'],
            'number with spaced letter' => ['Am Weg 3 b', 'Am Weg', '3 b'],
            'number range' => ['Hauptstraße 5-7', 'Hauptstraße', '5-7'],
            'number in street name' => ['Straße des 17. Juni 135', 'Straße des 17. Juni', '135'],
            'comma before number' => ['Bahnhofstraße, 4', 'Bahnhofstraße', '4'],
            'leading number' => ['10 Downing Street', 'Downing Street', '10'],
            'no number' => ['Packstation', 'Packstation', null],
        ];
    }

    public function testMapTakesCountryCityAndSecondLine(): void
    {
        // Arrange
        $paypalOrderResponseTransfer = $this->createResponse('Unter den Linden 1', 'Jane Doe');
        $paypalOrderResponseTransfer->getShippingAddressOrFail()->setAddressLine2('c/o Example GmbH')->setCountryCode('de');

        // Act
        $addressTransfer = $this->map($paypalOrderResponseTransfer);

        // Assert
        $this->assertSame('c/o Example GmbH', $addressTransfer->getAddress3());
        $this->assertSame('10117', $addressTransfer->getZipCode());
        $this->assertSame('Berlin', $addressTransfer->getCity());
        $this->assertSame('DE', $addressTransfer->getIso2Code());
        $this->assertSame('buyer@example.com', $addressTransfer->getEmail());
        $this->assertSame('n/a', $addressTransfer->getSalutation());
    }

    /**
     * @dataProvider nameDataProvider
     */
    public function testMapSplitsShippingName(?string $fullName, string $expectedFirstName, string $expectedLastName): void
    {
        // Act
        $addressTransfer = $this->map($this->createResponse('Unter den Linden 1', $fullName));

        // Assert
        $this->assertSame($expectedFirstName, $addressTransfer->getFirstName());
        $this->assertSame($expectedLastName, $addressTransfer->getLastName());
    }

    /**
     * @return array<string, array{string|null, string, string}>
     */
    public function nameDataProvider(): array
    {
        return [
            'first and last name' => ['Max Mustermann', 'Max', 'Mustermann'],
            'several first names' => ['Anna Maria Schmidt', 'Anna Maria', 'Schmidt'],
            'single word uses payer first name' => ['Mustermann', 'Jane', 'Mustermann'],
            'missing name uses payer' => [null, 'Jane', 'Doe'],
        ];
    }

    protected function map(PaypalOrderResponseTransfer $paypalOrderResponseTransfer): AddressTransfer
    {
        return (new PaypalExpressAddressMapper(new PaypalConfig()))
            ->mapPaypalOrderResponseTransferToAddressTransfer($paypalOrderResponseTransfer, new AddressTransfer());
    }

    protected function createResponse(string $addressLine, ?string $fullName): PaypalOrderResponseTransfer
    {
        return (new PaypalOrderResponseTransfer())
            ->setPayerEmail('buyer@example.com')
            ->setPayerGivenName('Jane')
            ->setPayerSurname('Doe')
            ->setShippingFullName($fullName)
            ->setShippingAddress(
                (new PaypalAddressTransfer())
                    ->setAddressLine1($addressLine)
                    ->setPostalCode('10117')
                    ->setCity('Berlin')
                    ->setCountryCode('DE'),
            );
    }
}
