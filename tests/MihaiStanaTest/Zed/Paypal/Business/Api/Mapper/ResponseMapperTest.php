<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Api\Mapper;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalApiResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\PaypalTransactionResponseTransfer;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\ResponseMapper;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Api
 * @group Mapper
 * @group ResponseMapperTest
 */
class ResponseMapperTest extends Unit
{
    public function testMapOrderResponseExtractsPayerActionLinkAndPayments(): void
    {
        // Arrange
        $paypalApiResponseTransfer = (new PaypalApiResponseTransfer())
            ->setIsSuccessful(true)
            ->setHttpStatusCode(201)
            ->setBody([
                'id' => '5O190127TN364715T',
                'status' => 'COMPLETED',
                'payer' => ['payer_id' => 'QYR5Z8XDVJNXQ'],
                'links' => [
                    ['rel' => 'self', 'href' => 'https://api-m.sandbox.paypal.com/v2/checkout/orders/5O190127TN364715T'],
                    ['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=5O190127TN364715T'],
                ],
                'purchase_units' => [[
                    'payments' => ['captures' => [['id' => '3C679366HH908993F', 'status' => 'COMPLETED']]],
                ]],
            ]);

        // Act
        $paypalOrderResponseTransfer = (new ResponseMapper())->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $paypalApiResponseTransfer,
            new PaypalOrderResponseTransfer(),
        );

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame('5O190127TN364715T', $paypalOrderResponseTransfer->getPaypalOrderId());
        $this->assertSame('https://www.sandbox.paypal.com/checkoutnow?token=5O190127TN364715T', $paypalOrderResponseTransfer->getApproveUrl());
        $this->assertSame('QYR5Z8XDVJNXQ', $paypalOrderResponseTransfer->getPayerId());
        $this->assertSame('3C679366HH908993F', $paypalOrderResponseTransfer->getCaptureId());
        $this->assertSame('COMPLETED', $paypalOrderResponseTransfer->getCaptureStatus());
        $this->assertNull($paypalOrderResponseTransfer->getAuthorizationId());
    }

    public function testMapOrderResponseFallsBackToApproveLink(): void
    {
        // Arrange
        $paypalApiResponseTransfer = (new PaypalApiResponseTransfer())
            ->setIsSuccessful(true)
            ->setBody(['id' => 'ORDER-1', 'links' => [['rel' => 'approve', 'href' => 'https://www.paypal.com/checkoutnow?token=ORDER-1']]]);

        // Act
        $paypalOrderResponseTransfer = (new ResponseMapper())->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $paypalApiResponseTransfer,
            new PaypalOrderResponseTransfer(),
        );

        // Assert
        $this->assertSame('https://www.paypal.com/checkoutnow?token=ORDER-1', $paypalOrderResponseTransfer->getApproveUrl());
    }

    public function testMapOrderResponseKeepsErrorOnFailure(): void
    {
        // Arrange
        $paypalApiErrorTransfer = (new PaypalApiErrorTransfer())->setName('UNPROCESSABLE_ENTITY');
        $paypalApiResponseTransfer = (new PaypalApiResponseTransfer())->setIsSuccessful(false)->setError($paypalApiErrorTransfer);

        // Act
        $paypalOrderResponseTransfer = (new ResponseMapper())->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $paypalApiResponseTransfer,
            new PaypalOrderResponseTransfer(),
        );

        // Assert
        $this->assertFalse($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame('UNPROCESSABLE_ENTITY', $paypalOrderResponseTransfer->getErrorOrFail()->getName());
        $this->assertNull($paypalOrderResponseTransfer->getPaypalOrderId());
    }

    public function testMapOrderResponseExtractsPayerAndShippingOfApprovedOrder(): void
    {
        // Arrange
        $paypalApiResponseTransfer = (new PaypalApiResponseTransfer())
            ->setIsSuccessful(true)
            ->setBody([
                'id' => 'ORDER-1',
                'status' => 'APPROVED',
                'payment_source' => [
        'paypal' => [
                    'email_address' => 'buyer@example.com',
                    'name' => ['given_name' => 'Jane', 'surname' => 'Doe'],
                    'phone_number' => ['national_number' => '301234567'],
                ]],
                'payer' => ['payer_id' => 'PAYER-1', 'email_address' => 'old@example.com'],
                'purchase_units' => [[
                    'amount' => ['currency_code' => 'EUR', 'value' => '10.00'],
                    'custom_id' => 'CART-1',
                    'shipping' => [
                        'name' => ['full_name' => 'Jane Doe'],
                        'address' => [
                            'address_line_1' => 'Unter den Linden 1',
                            'admin_area_2' => 'Berlin',
                            'postal_code' => '10117',
                            'country_code' => 'DE',
                        ],
                    ],
                ]],
            ]);

        // Act
        $paypalOrderResponseTransfer = (new ResponseMapper())->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            $paypalApiResponseTransfer,
            new PaypalOrderResponseTransfer(),
        );

        // Assert
        $this->assertSame('EUR', $paypalOrderResponseTransfer->getCurrencyCode());
        $this->assertSame('CART-1', $paypalOrderResponseTransfer->getCustomId());
        $this->assertSame('buyer@example.com', $paypalOrderResponseTransfer->getPayerEmail());
        $this->assertSame('Jane', $paypalOrderResponseTransfer->getPayerGivenName());
        $this->assertSame('Doe', $paypalOrderResponseTransfer->getPayerSurname());
        $this->assertSame('301234567', $paypalOrderResponseTransfer->getPayerPhone());
        $this->assertSame('Jane Doe', $paypalOrderResponseTransfer->getShippingFullName());
        $this->assertSame('Unter den Linden 1', $paypalOrderResponseTransfer->getShippingAddressOrFail()->getAddressLine1());
        $this->assertSame('Berlin', $paypalOrderResponseTransfer->getShippingAddressOrFail()->getCity());
    }

    public function testMapOrderResponseKeepsOrderIdForEmptyPatchResponse(): void
    {
        // Act
        $paypalOrderResponseTransfer = (new ResponseMapper())->mapPaypalApiResponseTransferToPaypalOrderResponseTransfer(
            (new PaypalApiResponseTransfer())->setIsSuccessful(true)->setHttpStatusCode(204)->setBody([]),
            (new PaypalOrderResponseTransfer())->setPaypalOrderId('ORDER-1'),
        );

        // Assert
        $this->assertTrue($paypalOrderResponseTransfer->getIsSuccessful());
        $this->assertSame('ORDER-1', $paypalOrderResponseTransfer->getPaypalOrderId());
    }

    public function testMapTransactionResponseKeepsDefaultsForEmptyBody(): void
    {
        // Arrange
        $paypalApiResponseTransfer = (new PaypalApiResponseTransfer())->setIsSuccessful(true)->setHttpStatusCode(204)->setBody([]);

        // Act
        $paypalTransactionResponseTransfer = (new ResponseMapper())->mapPaypalApiResponseTransferToPaypalTransactionResponseTransfer(
            $paypalApiResponseTransfer,
            (new PaypalTransactionResponseTransfer())->setId('AUTH-1')->setStatus('VOIDED'),
        );

        // Assert
        $this->assertTrue($paypalTransactionResponseTransfer->getIsSuccessful());
        $this->assertSame('AUTH-1', $paypalTransactionResponseTransfer->getId());
        $this->assertSame('VOIDED', $paypalTransactionResponseTransfer->getStatus());
    }
}
