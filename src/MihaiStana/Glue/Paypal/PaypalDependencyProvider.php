<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal;

use Spryker\Glue\Kernel\AbstractBundleDependencyProvider;
use Spryker\Glue\Kernel\Container;

class PaypalDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string CLIENT_PAYPAL = 'CLIENT_PAYPAL';

    public const string CLIENT_CARTS_REST_API = 'CLIENT_CARTS_REST_API';

    public function provideDependencies(Container $container): Container
    {
        $container = parent::provideDependencies($container);
        $container = $this->addPaypalClient($container);
        $container = $this->addCartsRestApiClient($container);

        return $container;
    }

    protected function addPaypalClient(Container $container): Container
    {
        $container->set(static::CLIENT_PAYPAL, function (Container $container) {
            return $container->getLocator()->paypal()->client();
        });

        return $container;
    }

    protected function addCartsRestApiClient(Container $container): Container
    {
        $container->set(static::CLIENT_CARTS_REST_API, function (Container $container) {
            return $container->getLocator()->cartsRestApi()->client();
        });

        return $container;
    }
}
