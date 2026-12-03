<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal;

use Spryker\Yves\Kernel\AbstractBundleDependencyProvider;
use Spryker\Yves\Kernel\Container;

/**
 * @method \MihaiStana\Yves\Paypal\PaypalConfig getConfig()
 */
class PaypalDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string SERVICE_ROUTER = 'routers';

    public const string CLIENT_LOCALE = 'CLIENT_LOCALE';

    public const string CLIENT_QUOTE = 'CLIENT_QUOTE';

    public const string CLIENT_CURRENCY = 'CLIENT_CURRENCY';

    public function provideDependencies(Container $container): Container
    {
        $container = parent::provideDependencies($container);
        $container = $this->addRouter($container);
        $container = $this->addLocaleClient($container);
        $container = $this->addQuoteClient($container);
        $container = $this->addCurrencyClient($container);

        return $container;
    }

    protected function addRouter(Container $container): Container
    {
        $container->set(static::SERVICE_ROUTER, function (Container $container) {
            return $container->getApplicationService(static::SERVICE_ROUTER);
        });

        return $container;
    }

    protected function addLocaleClient(Container $container): Container
    {
        $container->set(static::CLIENT_LOCALE, function (Container $container) {
            return $container->getLocator()->locale()->client();
        });

        return $container;
    }

    protected function addQuoteClient(Container $container): Container
    {
        $container->set(static::CLIENT_QUOTE, function (Container $container) {
            return $container->getLocator()->quote()->client();
        });

        return $container;
    }

    protected function addCurrencyClient(Container $container): Container
    {
        $container->set(static::CLIENT_CURRENCY, function (Container $container) {
            return $container->getLocator()->currency()->client();
        });

        return $container;
    }
}
