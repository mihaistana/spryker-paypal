<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Processor\Express;

use Generated\Shared\Transfer\RestPaypalExpressApprovalsAttributesTransfer;
use Generated\Shared\Transfer\RestPaypalExpressOrdersAttributesTransfer;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResponseInterface;
use Spryker\Glue\GlueApplication\Rest\Request\Data\RestRequestInterface;

interface ExpressCheckoutProcessorInterface
{
    /**
     * Specification:
     * - Loads the customer or guest cart of the request and creates a PayPal Express order for it.
     * - The PayPal order stores the cart uuid as `custom_id`; only this cart can complete it.
     */
    public function createOrder(
        RestRequestInterface $restRequest,
        RestPaypalExpressOrdersAttributesTransfer $restPaypalExpressOrdersAttributesTransfer,
    ): RestResponseInterface;

    /**
     * Specification:
     * - Verifies the PayPal order approved in the JS SDK for the cart and returns the buyer and the shipping
     *   address selected on PayPal, ready for `POST /checkout`.
     */
    public function approveOrder(
        RestRequestInterface $restRequest,
        RestPaypalExpressApprovalsAttributesTransfer $restPaypalExpressApprovalsAttributesTransfer,
    ): RestResponseInterface;
}
