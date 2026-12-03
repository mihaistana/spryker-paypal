<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Plugin\GlueStorefrontApiApplication;

use MihaiStana\Glue\Paypal\Controller\WebhookController;
use Spryker\Glue\GlueApplicationExtension\Dependency\Plugin\RouteProviderPluginInterface;
use Spryker\Glue\Kernel\AbstractPlugin;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * @method \MihaiStana\Glue\Paypal\PaypalFactory getFactory()
 */
class PaypalWebhookRouteProviderPlugin extends AbstractPlugin implements RouteProviderPluginInterface
{
    public const string ROUTE_NAME_WEBHOOK = 'paypalWebhookPost';

    protected const string PATH_WEBHOOK = '/paypal/webhook';

    protected const string RESOURCE_NAME = 'paypalWebhook';

    /**
     * {@inheritDoc}
     * - Adds `POST /paypal/webhook` for PayPal webhooks of shops without a public Yves.
     * - Plain route, not a JSON:API resource: PayPal posts `application/json` without authentication.
     *
     * @api
     */
    public function addRoutes(RouteCollection $routeCollection): RouteCollection
    {
        $route = (new Route(static::PATH_WEBHOOK))
            ->setDefaults([
                '_controller' => [WebhookController::class, 'postAction'],
                '_resourceName' => static::RESOURCE_NAME,
            ])
            ->setMethods(Request::METHOD_POST);

        $routeCollection->add(static::ROUTE_NAME_WEBHOOK, $route);

        return $routeCollection;
    }
}
