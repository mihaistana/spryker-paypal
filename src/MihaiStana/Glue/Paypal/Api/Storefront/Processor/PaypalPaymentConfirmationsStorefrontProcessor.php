<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Glue\Paypal\Api\Storefront\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Generated\Api\Storefront\PaypalPaymentConfirmationsStorefrontResource;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Shared\Paypal\PaypalConfig;
use Spryker\Glue\Kernel\FactoryResolverAwareTrait;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Requires the `spryker/api-platform` integration (schema `resources/api/storefront/paypal-payment-confirmations.resource.yml`).
 *
 * Spryker only auto-registers clients of Spryker and project modules in the Symfony container, so the client is
 * taken from the module's Glue factory instead of being autowired.
 *
 * @method \MihaiStana\Glue\Paypal\PaypalFactory getFactory()
 *
 * @implements \ApiPlatform\State\ProcessorInterface<\Generated\Api\Storefront\PaypalPaymentConfirmationsStorefrontResource, \Generated\Api\Storefront\PaypalPaymentConfirmationsStorefrontResource>
 */
class PaypalPaymentConfirmationsStorefrontProcessor implements ProcessorInterface
{
    use FactoryResolverAwareTrait;

    protected const string ERROR_NAME_PAYMENT_NOT_FOUND = 'PAYMENT_NOT_FOUND';

    /**
     * @param \Generated\Api\Storefront\PaypalPaymentConfirmationsStorefrontResource $data
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PaypalPaymentConfirmationsStorefrontResource
    {
        $paypalOrderResponseTransfer = $this->getPaypalClient()->completeOrder(
            (new PaypalPaymentCriteriaTransfer())->setPaypalOrderId((string)$data->getPaymentIdentifier()),
        );

        if ($paypalOrderResponseTransfer->getError()?->getName() === static::ERROR_NAME_PAYMENT_NOT_FOUND) {
            throw new NotFoundHttpException('No PayPal payment exists for this payment identifier.');
        }

        $resource = PaypalPaymentConfirmationsStorefrontResource::fromArray([
            'paymentIdentifier' => $data->getPaymentIdentifier(),
            'orderReference' => $paypalOrderResponseTransfer->getOrderReference(),
        ]);

        if ($paypalOrderResponseTransfer->getIsSuccessful()) {
            return $resource->setPaymentStatus(PaypalConfig::PAYMENT_CONFIRMATION_STATUS_COMPLETED);
        }

        if ($paypalOrderResponseTransfer->getIsRecoverable() && $paypalOrderResponseTransfer->getApproveUrl() !== null) {
            return $resource
                ->setPaymentStatus(PaypalConfig::PAYMENT_CONFIRMATION_STATUS_DECLINED)
                ->setApproveUrl($paypalOrderResponseTransfer->getApproveUrl());
        }

        return $resource
            ->setPaymentStatus(PaypalConfig::PAYMENT_CONFIRMATION_STATUS_FAILED)
            ->setErrorName($paypalOrderResponseTransfer->getError()?->getName());
    }

    protected function getPaypalClient(): PaypalClientInterface
    {
        return $this->getFactory()->getPaypalClient();
    }
}
