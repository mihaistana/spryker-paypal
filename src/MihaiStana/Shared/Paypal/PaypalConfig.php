<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Shared\Paypal;

use Spryker\Shared\Kernel\AbstractSharedConfig;

class PaypalConfig extends AbstractSharedConfig
{
    /**
     * @api
     */
    public const string PAYMENT_PROVIDER_NAME = 'Paypal';

    /**
     * Specification:
     * - Payment selection key and payment method key of the PayPal wallet method.
     *
     * @api
     */
    public const string PAYMENT_METHOD_PAYPAL = 'paypal';

    /**
     * @api
     */
    public const string PAYMENT_INTENT_CAPTURE = 'CAPTURE';

    /**
     * @api
     */
    public const string PAYMENT_INTENT_AUTHORIZE = 'AUTHORIZE';

    /**
     * Specification:
     * - Outcome of a payment confirmation reported to headless frontends: captured or authorized.
     *
     * @api
     */
    public const string PAYMENT_CONFIRMATION_STATUS_COMPLETED = 'completed';

    /**
     * Specification:
     * - PayPal declined the funding source; the buyer must be sent back to the approve link.
     *
     * @api
     */
    public const string PAYMENT_CONFIRMATION_STATUS_DECLINED = 'declined';

    /**
     * Specification:
     * - The payment failed; the OMS cancels the order.
     *
     * @api
     */
    public const string PAYMENT_CONFIRMATION_STATUS_FAILED = 'failed';
}
