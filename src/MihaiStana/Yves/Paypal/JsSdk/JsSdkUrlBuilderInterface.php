<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\JsSdk;

interface JsSdkUrlBuilderInterface
{
    /**
     * Specification:
     * - Builds the PayPal JS SDK URL with client id, current currency, intent and locale.
     * - The URL is the same for every widget of a page, so the SDK is loaded once.
     * - With Pay Later enabled, loads the `messages` component and forces the Pay Later funding source.
     * - Returns `null` without client id or current currency.
     */
    public function buildSdkUrl(): ?string;
}
