<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Plugin\Router;

use Spryker\Yves\Router\Plugin\RouteProvider\AbstractRouteProviderPlugin;
use Spryker\Yves\Router\Route\RouteCollection;

class PaypalRouteProviderPlugin extends AbstractRouteProviderPlugin
{
    public const string ROUTE_NAME_WEBHOOK = 'paypal-webhook';

    public const string ROUTE_NAME_RETURN = 'paypal-return';

    public const string ROUTE_NAME_CANCEL = 'paypal-cancel';

    public const string ROUTE_NAME_EXPRESS_CREATE_ORDER = 'paypal-express-create-order';

    public const string ROUTE_NAME_EXPRESS_APPROVE = 'paypal-express-approve';

    protected const string MODULE_NAME = 'Paypal';

    /**
     * {@inheritDoc}
     * - Adds `POST /paypal/webhook`, the URL to register as webhook in the PayPal app.
     * - Adds `GET /paypal/return` and `GET /paypal/cancel`, where PayPal sends the buyer back to.
     * - Adds `POST /paypal/express/create-order` and `POST /paypal/express/approve` for the PayPal Express buttons.
     *
     * @api
     */
    public function addRoutes(RouteCollection $routeCollection): RouteCollection
    {
        $routeCollection->add(
            static::ROUTE_NAME_WEBHOOK,
            $this->buildPostRoute('/paypal/webhook', static::MODULE_NAME, 'Webhook', 'indexAction'),
        );

        $routeCollection->add(
            static::ROUTE_NAME_RETURN,
            $this->buildGetRoute('/paypal/return', static::MODULE_NAME, 'Checkout', 'returnAction'),
        );

        $routeCollection->add(
            static::ROUTE_NAME_CANCEL,
            $this->buildGetRoute('/paypal/cancel', static::MODULE_NAME, 'Checkout', 'cancelAction'),
        );

        $routeCollection->add(
            static::ROUTE_NAME_EXPRESS_CREATE_ORDER,
            $this->buildPostRoute('/paypal/express/create-order', static::MODULE_NAME, 'ExpressCheckout', 'createOrderAction'),
        );

        $routeCollection->add(
            static::ROUTE_NAME_EXPRESS_APPROVE,
            $this->buildPostRoute('/paypal/express/approve', static::MODULE_NAME, 'ExpressCheckout', 'approveAction'),
        );

        return $routeCollection;
    }
}
