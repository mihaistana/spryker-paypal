<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal;

use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Glue\Paypal\Processor\Express\ExpressCheckoutProcessor;
use MihaiStana\Glue\Paypal\Processor\Express\ExpressCheckoutProcessorInterface;
use MihaiStana\Glue\Paypal\Processor\Webhook\WebhookForwarder;
use MihaiStana\Glue\Paypal\Processor\Webhook\WebhookForwarderInterface;
use Spryker\Client\CartsRestApi\CartsRestApiClientInterface;
use Spryker\Glue\Kernel\AbstractStorefrontApiFactory;

class PaypalFactory extends AbstractStorefrontApiFactory
{
    public function createWebhookForwarder(): WebhookForwarderInterface
    {
        return new WebhookForwarder($this->getPaypalClient());
    }

    public function createExpressCheckoutProcessor(): ExpressCheckoutProcessorInterface
    {
        return new ExpressCheckoutProcessor(
            $this->getPaypalClient(),
            $this->getCartsRestApiClient(),
            $this->getResourceBuilder(),
        );
    }

    public function getCartsRestApiClient(): CartsRestApiClientInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::CLIENT_CARTS_REST_API);
    }

    public function getPaypalClient(): PaypalClientInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::CLIENT_PAYPAL);
    }
}
