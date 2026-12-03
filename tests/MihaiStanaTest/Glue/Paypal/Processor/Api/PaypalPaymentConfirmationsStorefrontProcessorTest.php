<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Glue\Paypal\Processor\Api;

use ApiPlatform\Metadata\Post;
use Codeception\Test\Unit;
use Generated\Api\Storefront\PaypalPaymentConfirmationsStorefrontResource;
use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalPaymentCriteriaTransfer;
use MihaiStana\Client\Paypal\PaypalClientInterface;
use MihaiStana\Glue\Paypal\Api\Storefront\Processor\PaypalPaymentConfirmationsStorefrontProcessor;
use MihaiStana\Glue\Paypal\PaypalFactory;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Runs only in projects with the API Platform integration (the resource class is generated).
 *
 * @group MihaiStanaTest
 * @group Glue
 * @group Paypal
 * @group Processor
 * @group Api
 * @group PaypalPaymentConfirmationsStorefrontProcessorTest
 */
class PaypalPaymentConfirmationsStorefrontProcessorTest extends Unit
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!class_exists(PaypalPaymentConfirmationsStorefrontResource::class)) {
            $this->markTestSkipped('API Platform resources are not generated in this project.');
        }
    }

    public function testProcessReportsCompletedPayment(): void
    {
        // Arrange
        $processor = $this->createProcessor((new PaypalOrderResponseTransfer())->setIsSuccessful(true)->setOrderReference('DE--1'));

        // Act
        $resource = $processor->process($this->createInput(), new Post());

        // Assert
        $this->assertSame('ORDER-1', $resource->getPaymentIdentifier());
        $this->assertSame('completed', $resource->getPaymentStatus());
        $this->assertSame('DE--1', $resource->getOrderReference());
        $this->assertNull($resource->getApproveUrl());
    }

    public function testProcessReportsDeclinedPaymentWithApproveUrl(): void
    {
        // Arrange
        $processor = $this->createProcessor(
            (new PaypalOrderResponseTransfer())
                ->setIsSuccessful(false)
                ->setIsRecoverable(true)
                ->setApproveUrl('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1'),
        );

        // Act
        $resource = $processor->process($this->createInput(), new Post());

        // Assert
        $this->assertSame('declined', $resource->getPaymentStatus());
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1', $resource->getApproveUrl());
    }

    public function testProcessReportsFailedPaymentWithErrorName(): void
    {
        // Arrange
        $processor = $this->createProcessor(
            (new PaypalOrderResponseTransfer())->setIsSuccessful(false)->setError((new PaypalApiErrorTransfer())->setName('UNPROCESSABLE_ENTITY')),
        );

        // Act
        $resource = $processor->process($this->createInput(), new Post());

        // Assert
        $this->assertSame('failed', $resource->getPaymentStatus());
        $this->assertSame('UNPROCESSABLE_ENTITY', $resource->getErrorName());
    }

    public function testProcessAnswersNotFoundForUnknownPayment(): void
    {
        // Arrange
        $processor = $this->createProcessor(
            (new PaypalOrderResponseTransfer())->setIsSuccessful(false)->setError((new PaypalApiErrorTransfer())->setName('PAYMENT_NOT_FOUND')),
        );

        // Assert
        $this->expectException(NotFoundHttpException::class);

        // Act
        $processor->process($this->createInput(), new Post());
    }

    protected function createProcessor(PaypalOrderResponseTransfer $paypalOrderResponseTransfer): PaypalPaymentConfirmationsStorefrontProcessor
    {
        $paypalClientMock = $this->createMock(PaypalClientInterface::class);
        $paypalClientMock->method('completeOrder')
            ->with($this->callback(fn (PaypalPaymentCriteriaTransfer $criteria): bool => $criteria->getPaypalOrderId() === 'ORDER-1'))
            ->willReturn($paypalOrderResponseTransfer);

        $paypalFactoryMock = $this->createMock(PaypalFactory::class);
        $paypalFactoryMock->method('getPaypalClient')->willReturn($paypalClientMock);

        $processor = new PaypalPaymentConfirmationsStorefrontProcessor();
        $processor->setFactory($paypalFactoryMock);

        return $processor;
    }

    protected function createInput(): PaypalPaymentConfirmationsStorefrontResource
    {
        return PaypalPaymentConfirmationsStorefrontResource::fromArray(['paymentIdentifier' => 'ORDER-1']);
    }
}
