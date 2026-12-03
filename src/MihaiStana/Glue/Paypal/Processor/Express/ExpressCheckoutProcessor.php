<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Processor\Express;

use Generated\Shared\Transfer\AddressTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\RestAddressTransfer;
use Generated\Shared\Transfer\RestCustomerTransfer;
use Generated\Shared\Transfer\RestErrorMessageTransfer;
use Generated\Shared\Transfer\RestPaypalExpressApprovalsAttributesTransfer;
use Generated\Shared\Transfer\RestPaypalExpressOrdersAttributesTransfer;
use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Glue\Paypal\PaypalConfig;
use Spryker\Client\CartsRestApi\CartsRestApiClientInterface;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResourceBuilderInterface;
use Spryker\Glue\GlueApplication\Rest\JsonApi\RestResponseInterface;
use Spryker\Glue\GlueApplication\Rest\Request\Data\RestRequestInterface;
use Symfony\Component\HttpFoundation\Response;

class ExpressCheckoutProcessor implements ExpressCheckoutProcessorInterface
{
    public function __construct(
        protected PaypalClientInterface $paypalClient,
        protected CartsRestApiClientInterface $cartsRestApiClient,
        protected RestResourceBuilderInterface $restResourceBuilder,
    ) {
    }

    public function createOrder(
        RestRequestInterface $restRequest,
        RestPaypalExpressOrdersAttributesTransfer $restPaypalExpressOrdersAttributesTransfer,
    ): RestResponseInterface {
        $quoteTransfer = $this->findQuote($restRequest, (string)$restPaypalExpressOrdersAttributesTransfer->getCartId());

        if ($quoteTransfer === null) {
            return $this->createErrorResponse(Response::HTTP_NOT_FOUND, PaypalConfig::RESPONSE_CODE_CART_NOT_FOUND, PaypalConfig::RESPONSE_DETAIL_CART_NOT_FOUND);
        }

        $paypalOrderResponseTransfer = $this->paypalClient->createExpressOrder($quoteTransfer);

        if (!$paypalOrderResponseTransfer->getIsSuccessful() || $paypalOrderResponseTransfer->getPaypalOrderId() === null) {
            return $this->createErrorResponse(Response::HTTP_UNPROCESSABLE_ENTITY, PaypalConfig::RESPONSE_CODE_EXPRESS_FAILED, PaypalConfig::RESPONSE_DETAIL_EXPRESS_FAILED);
        }

        $paypalOrderId = $paypalOrderResponseTransfer->getPaypalOrderId();

        return $this->restResourceBuilder->createRestResponse()->addResource(
            $this->restResourceBuilder->createRestResource(
                PaypalConfig::RESOURCE_PAYPAL_EXPRESS_ORDERS,
                $paypalOrderId,
                (new RestPaypalExpressOrdersAttributesTransfer())
                    ->setCartId($quoteTransfer->getUuid())
                    ->setPaypalOrderId($paypalOrderId),
            ),
        );
    }

    public function approveOrder(
        RestRequestInterface $restRequest,
        RestPaypalExpressApprovalsAttributesTransfer $restPaypalExpressApprovalsAttributesTransfer,
    ): RestResponseInterface {
        $paypalOrderId = (string)$restPaypalExpressApprovalsAttributesTransfer->getPaypalOrderId();

        if ($paypalOrderId === '') {
            return $this->createErrorResponse(Response::HTTP_UNPROCESSABLE_ENTITY, PaypalConfig::RESPONSE_CODE_REQUEST_INVALID, PaypalConfig::RESPONSE_DETAIL_REQUEST_INVALID);
        }

        $quoteTransfer = $this->findQuote($restRequest, (string)$restPaypalExpressApprovalsAttributesTransfer->getCartId());

        if ($quoteTransfer === null) {
            return $this->createErrorResponse(Response::HTTP_NOT_FOUND, PaypalConfig::RESPONSE_CODE_CART_NOT_FOUND, PaypalConfig::RESPONSE_DETAIL_CART_NOT_FOUND);
        }

        $paypalExpressApprovalResponseTransfer = $this->paypalClient->approveExpressOrder(
            (new PaypalExpressApprovalRequestTransfer())
                ->setQuote($quoteTransfer)
                ->setPaypalOrderId($paypalOrderId),
        );

        if (!$paypalExpressApprovalResponseTransfer->getIsSuccessful()) {
            return $this->createErrorResponse(Response::HTTP_UNPROCESSABLE_ENTITY, PaypalConfig::RESPONSE_CODE_EXPRESS_FAILED, PaypalConfig::RESPONSE_DETAIL_EXPRESS_FAILED);
        }

        $approvedQuoteTransfer = $paypalExpressApprovalResponseTransfer->getQuoteOrFail();

        return $this->restResourceBuilder->createRestResponse()->addResource(
            $this->restResourceBuilder->createRestResource(
                PaypalConfig::RESOURCE_PAYPAL_EXPRESS_APPROVALS,
                $paypalOrderId,
                (new RestPaypalExpressApprovalsAttributesTransfer())
                    ->setCartId($quoteTransfer->getUuid())
                    ->setPaypalOrderId($paypalOrderId)
                    ->setCustomer($this->mapCustomer($approvedQuoteTransfer->getCustomer()))
                    ->setShippingAddress($this->mapAddress($approvedQuoteTransfer->getShippingAddress())),
            ),
        );
    }

    /**
     * Same lookup as `/carts` and `/guest-carts`: the cart must belong to the customer of the access token or to
     * the guest of the `X-Anonymous-Customer-Unique-Id` header.
     */
    protected function findQuote(RestRequestInterface $restRequest, string $cartId): ?QuoteTransfer
    {
        $restUserTransfer = $restRequest->getRestUser();

        if ($cartId === '' || $restUserTransfer === null || $restUserTransfer->getNaturalIdentifier() === null) {
            return null;
        }

        $quoteResponseTransfer = $this->cartsRestApiClient->findQuoteByUuid(
            (new QuoteTransfer())
                ->setUuid($cartId)
                ->setCustomerReference($restUserTransfer->getNaturalIdentifier())
                ->setCustomer(
                    (new CustomerTransfer())
                        ->setIdCustomer($restUserTransfer->getSurrogateIdentifier())
                        ->setCustomerReference($restUserTransfer->getNaturalIdentifier())
                        ->setIsGuest($restUserTransfer->getSurrogateIdentifier() === null),
                ),
        );

        if (!$quoteResponseTransfer->getIsSuccessful()) {
            return null;
        }

        return $quoteResponseTransfer->getQuoteTransfer();
    }

    protected function mapCustomer(?CustomerTransfer $customerTransfer): ?RestCustomerTransfer
    {
        if ($customerTransfer === null) {
            return null;
        }

        return (new RestCustomerTransfer())
            ->setSalutation($customerTransfer->getSalutation())
            ->setFirstName($customerTransfer->getFirstName())
            ->setLastName($customerTransfer->getLastName())
            ->setEmail($customerTransfer->getEmail());
    }

    protected function mapAddress(?AddressTransfer $addressTransfer): ?RestAddressTransfer
    {
        if ($addressTransfer === null) {
            return null;
        }

        return (new RestAddressTransfer())
            ->setSalutation($addressTransfer->getSalutation())
            ->setFirstName($addressTransfer->getFirstName())
            ->setLastName($addressTransfer->getLastName())
            ->setAddress1($addressTransfer->getAddress1())
            ->setAddress2($addressTransfer->getAddress2())
            ->setAddress3($addressTransfer->getAddress3())
            ->setZipCode($addressTransfer->getZipCode())
            ->setCity($addressTransfer->getCity())
            ->setIso2Code($addressTransfer->getIso2Code())
            ->setPhone($addressTransfer->getPhone());
    }

    protected function createErrorResponse(int $status, string $code, string $detail): RestResponseInterface
    {
        return $this->restResourceBuilder->createRestResponse()->addError(
            (new RestErrorMessageTransfer())
                ->setStatus($status)
                ->setCode($code)
                ->setDetail($detail),
        );
    }
}
