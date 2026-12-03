<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal;

use Spryker\Glue\Kernel\AbstractBundleConfig;

class PaypalConfig extends AbstractBundleConfig
{
    public const string RESOURCE_PAYPAL_EXPRESS_ORDERS = 'paypal-express-orders';

    public const string RESOURCE_PAYPAL_EXPRESS_APPROVALS = 'paypal-express-approvals';

    public const string CONTROLLER_PAYPAL_EXPRESS_ORDERS = 'paypal-express-orders-resource';

    public const string CONTROLLER_PAYPAL_EXPRESS_APPROVALS = 'paypal-express-approvals-resource';

    public const string ACTION_POST = 'post';

    public const string RESPONSE_CODE_CART_NOT_FOUND = '6301';

    public const string RESPONSE_CODE_EXPRESS_FAILED = '6302';

    public const string RESPONSE_CODE_REQUEST_INVALID = '6303';

    public const string RESPONSE_DETAIL_CART_NOT_FOUND = 'Cart with given uuid not found.';

    public const string RESPONSE_DETAIL_EXPRESS_FAILED = 'PayPal Express could not be completed.';

    public const string RESPONSE_DETAIL_REQUEST_INVALID = 'cartId and paypalOrderId are required.';
}
