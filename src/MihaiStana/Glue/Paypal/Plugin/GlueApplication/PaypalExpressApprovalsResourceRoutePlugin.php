<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Plugin\GlueApplication;

use Generated\Shared\Transfer\RestPaypalExpressApprovalsAttributesTransfer;
use MihaiStana\Glue\Paypal\PaypalConfig;
use Spryker\Glue\GlueApplicationExtension\Dependency\Plugin\ResourceRouteCollectionInterface;
use Spryker\Glue\GlueApplicationExtension\Dependency\Plugin\ResourceRoutePluginInterface;
use Spryker\Glue\Kernel\AbstractPlugin;

/**
 * @method \MihaiStana\Glue\Paypal\PaypalFactory getFactory()
 */
class PaypalExpressApprovalsResourceRoutePlugin extends AbstractPlugin implements ResourceRoutePluginInterface
{
    /**
     * {@inheritDoc}
     * - Adds `POST /paypal-express-approvals` for customer carts (access token) and guest carts (`X-Anonymous-Customer-Unique-Id`).
     *
     * @api
     */
    public function configure(ResourceRouteCollectionInterface $resourceRouteCollection): ResourceRouteCollectionInterface
    {
        $resourceRouteCollection->addPost(PaypalConfig::ACTION_POST, false);

        return $resourceRouteCollection;
    }

    /**
     * @api
     */
    public function getResourceType(): string
    {
        return PaypalConfig::RESOURCE_PAYPAL_EXPRESS_APPROVALS;
    }

    /**
     * @api
     */
    public function getController(): string
    {
        return PaypalConfig::CONTROLLER_PAYPAL_EXPRESS_APPROVALS;
    }

    /**
     * @api
     */
    public function getResourceAttributesClassName(): string
    {
        return RestPaypalExpressApprovalsAttributesTransfer::class;
    }
}
