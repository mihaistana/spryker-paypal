<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\JsSdk;

use MihaiStana\Yves\Paypal\PaypalConfig;
use Spryker\Client\Currency\CurrencyClientInterface;
use Spryker\Client\Locale\LocaleClientInterface;

class JsSdkUrlBuilder implements JsSdkUrlBuilderInterface
{
    protected const string COMPONENT_BUTTONS = 'buttons';

    protected const string COMPONENT_MESSAGES = 'messages';

    protected const string FUNDING_PAY_LATER = 'paylater';

    public function __construct(
        protected PaypalConfig $paypalConfig,
        protected CurrencyClientInterface $currencyClient,
        protected LocaleClientInterface $localeClient,
    ) {
    }

    public function buildSdkUrl(): ?string
    {
        $clientId = $this->paypalConfig->getJsSdkClientId();
        $currencyCode = $this->currencyClient->getCurrent()->getCode();

        if ($clientId === '' || $currencyCode === null) {
            return null;
        }

        $isPayLaterEnabled = $this->paypalConfig->isPayLaterEnabled();

        // `commit=false`: express buyers confirm the order in the shop after choosing the shipment method.
        $parameters = [
            'client-id' => $clientId,
            'currency' => $currencyCode,
            'intent' => $this->paypalConfig->getJsSdkIntent(),
            'commit' => 'false',
            'components' => implode(',', $isPayLaterEnabled ? [static::COMPONENT_BUTTONS, static::COMPONENT_MESSAGES] : [static::COMPONENT_BUTTONS]),
            'locale' => $this->localeClient->getCurrentLocale(),
        ];

        if ($isPayLaterEnabled) {
            $parameters['enable-funding'] = static::FUNDING_PAY_LATER;
        }

        return sprintf('%s?%s', $this->paypalConfig->getJsSdkUrl(), http_build_query($parameters));
    }
}
