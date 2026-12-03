<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Controller;

use Generated\Shared\Transfer\RestPaypalExpressOrdersAttributesTransfer;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResponseInterface;
use Spryker\Glue\GlueApplication\Rest\Request\Data\RestRequestInterface;
use Spryker\Glue\Kernel\Controller\AbstractController;

/**
 * @method \MihaiStana\Glue\Paypal\PaypalFactory getFactory()
 */
class PaypalExpressOrdersResourceController extends AbstractController
{
    public function postAction(
        RestRequestInterface $restRequest,
        RestPaypalExpressOrdersAttributesTransfer $restPaypalExpressOrdersAttributesTransfer,
    ): RestResponseInterface {
        return $this->getFactory()->createExpressCheckoutProcessor()->createOrder($restRequest, $restPaypalExpressOrdersAttributesTransfer);
    }
}
