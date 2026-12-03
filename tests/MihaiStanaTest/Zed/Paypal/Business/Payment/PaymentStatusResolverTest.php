<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStanaTest\Zed\Paypal\Business\Payment;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentStatusResolver;
use MihaiStana\Zed\Paypal\PaypalConfig;

/**
 * @group MihaiStanaTest
 * @group Zed
 * @group Paypal
 * @group Business
 * @group Payment
 * @group PaymentStatusResolverTest
 */
class PaymentStatusResolverTest extends Unit
{
    /**
     * @dataProvider resolveStatusDataProvider
     */
    public function testResolveStatus(PaypalOrderResponseTransfer $paypalOrderResponseTransfer, string $currentStatus, string $expectedStatus): void
    {
        $this->assertSame($expectedStatus, (new PaymentStatusResolver())->resolveStatus($paypalOrderResponseTransfer, $currentStatus));
    }

    /**
     * @return array<string, array{\Generated\Shared\Transfer\PaypalOrderResponseTransfer, string, string}>
     */
    public function resolveStatusDataProvider(): array
    {
        return [
            'completed capture' => [
                (new PaypalOrderResponseTransfer())->setStatus('COMPLETED')->setCaptureStatus('COMPLETED'),
                PaypalConfig::PAYMENT_STATUS_CREATED,
                PaypalConfig::PAYMENT_STATUS_CAPTURED,
            ],
            'pending capture' => [
                (new PaypalOrderResponseTransfer())->setStatus('COMPLETED')->setCaptureStatus('PENDING'),
                PaypalConfig::PAYMENT_STATUS_CREATED,
                PaypalConfig::PAYMENT_STATUS_CAPTURE_PENDING,
            ],
            'declined capture' => [
                (new PaypalOrderResponseTransfer())->setCaptureStatus('DECLINED'),
                PaypalConfig::PAYMENT_STATUS_CAPTURE_PENDING,
                PaypalConfig::PAYMENT_STATUS_CAPTURE_FAILED,
            ],
            'created authorization' => [
                (new PaypalOrderResponseTransfer())->setStatus('COMPLETED')->setAuthorizationStatus('CREATED'),
                PaypalConfig::PAYMENT_STATUS_CREATED,
                PaypalConfig::PAYMENT_STATUS_AUTHORIZED,
            ],
            'capture wins over authorization' => [
                (new PaypalOrderResponseTransfer())->setAuthorizationStatus('CAPTURED')->setCaptureStatus('COMPLETED'),
                PaypalConfig::PAYMENT_STATUS_AUTHORIZED,
                PaypalConfig::PAYMENT_STATUS_CAPTURED,
            ],
            'expired authorization' => [
                (new PaypalOrderResponseTransfer())->setAuthorizationStatus('EXPIRED'),
                PaypalConfig::PAYMENT_STATUS_AUTHORIZED,
                PaypalConfig::PAYMENT_STATUS_AUTHORIZATION_FAILED,
            ],
            'approved order' => [
                (new PaypalOrderResponseTransfer())->setStatus('APPROVED'),
                PaypalConfig::PAYMENT_STATUS_CREATED,
                PaypalConfig::PAYMENT_STATUS_APPROVED,
            ],
            'approved order keeps new express payment' => [
                (new PaypalOrderResponseTransfer())->setStatus('APPROVED'),
                PaypalConfig::PAYMENT_STATUS_NEW,
                PaypalConfig::PAYMENT_STATUS_NEW,
            ],
            'approved order keeps failed payment' => [
                (new PaypalOrderResponseTransfer())->setStatus('APPROVED'),
                PaypalConfig::PAYMENT_STATUS_CREATE_FAILED,
                PaypalConfig::PAYMENT_STATUS_CREATE_FAILED,
            ],
            'order waiting for payer keeps status' => [
                (new PaypalOrderResponseTransfer())->setStatus('PAYER_ACTION_REQUIRED'),
                PaypalConfig::PAYMENT_STATUS_CREATED,
                PaypalConfig::PAYMENT_STATUS_CREATED,
            ],
            'refunds are not overwritten' => [
                (new PaypalOrderResponseTransfer())->setCaptureStatus('PARTIALLY_REFUNDED'),
                PaypalConfig::PAYMENT_STATUS_PARTIALLY_REFUNDED,
                PaypalConfig::PAYMENT_STATUS_PARTIALLY_REFUNDED,
            ],
        ];
    }
}
