<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Yves\Paypal\JsSdk;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CurrencyTransfer;
use MihaiStana\Yves\Paypal\JsSdk\JsSdkUrlBuilder;
use MihaiStana\Yves\Paypal\PaypalConfig;
use Spryker\Client\Currency\CurrencyClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;

/**
 * @group MihaiStanaTest
 * @group Yves
 * @group Paypal
 * @group JsSdk
 * @group JsSdkUrlBuilderTest
 */
class JsSdkUrlBuilderTest extends Unit
{
    public function testBuildSdkUrlLoadsButtonsAndPayLater(): void
    {
        // Act
        $url = $this->createBuilder('CLIENT-ID', true)->buildSdkUrl();

        // Assert
        $this->assertSame(
            'https://www.paypal.com/sdk/js?client-id=CLIENT-ID&currency=EUR&intent=authorize&commit=false&components=buttons%2Cmessages&locale=de_DE&enable-funding=paylater',
            $url,
        );
    }

    public function testBuildSdkUrlWithoutPayLaterLoadsButtonsOnly(): void
    {
        // Act
        $url = $this->createBuilder('CLIENT-ID', false)->buildSdkUrl();

        // Assert
        $this->assertSame(
            'https://www.paypal.com/sdk/js?client-id=CLIENT-ID&currency=EUR&intent=authorize&commit=false&components=buttons&locale=de_DE',
            $url,
        );
    }

    public function testBuildSdkUrlRequiresClientId(): void
    {
        $this->assertNull($this->createBuilder('', true)->buildSdkUrl());
    }

    protected function createBuilder(string $clientId, bool $isPayLaterEnabled): JsSdkUrlBuilder
    {
        $paypalConfigMock = $this->getMockBuilder(PaypalConfig::class)
            ->onlyMethods(['getJsSdkClientId', 'getJsSdkIntent', 'isPayLaterEnabled'])
            ->getMock();
        $paypalConfigMock->method('getJsSdkClientId')->willReturn($clientId);
        $paypalConfigMock->method('getJsSdkIntent')->willReturn('authorize');
        $paypalConfigMock->method('isPayLaterEnabled')->willReturn($isPayLaterEnabled);

        $currencyClientMock = $this->createMock(CurrencyClientInterface::class);
        $currencyClientMock->method('getCurrent')->willReturn((new CurrencyTransfer())->setCode('EUR')->setFractionDigits(2));

        $localeClientMock = $this->createMock(LocaleClientInterface::class);
        $localeClientMock->method('getCurrentLocale')->willReturn('de_DE');

        return new JsSdkUrlBuilder($paypalConfigMock, $currencyClientMock, $localeClientMock);
    }
}
