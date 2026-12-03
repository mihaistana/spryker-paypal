<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Payment;

use Generated\Shared\Transfer\PaypalPaymentTransactionTransfer;
use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Zed\Paypal\Persistence\PaypalEntityManagerInterface;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;

class PaymentWriter implements PaymentWriterInterface
{
    use TransactionTrait;

    public function __construct(protected PaypalEntityManagerInterface $paypalEntityManager)
    {
    }

    public function savePayment(
        PaypalPaymentTransfer $paypalPaymentTransfer,
        ?PaypalPaymentTransactionTransfer $paypalPaymentTransactionTransfer = null,
    ): PaypalPaymentTransfer {
        return $this->getTransactionHandler()->handleTransaction(
            function () use ($paypalPaymentTransfer, $paypalPaymentTransactionTransfer): PaypalPaymentTransfer {
                $paypalPaymentTransfer = $this->paypalEntityManager->savePayment($paypalPaymentTransfer);

                if ($paypalPaymentTransactionTransfer !== null) {
                    $this->paypalEntityManager->createPaymentTransaction(
                        (clone $paypalPaymentTransactionTransfer)->setFkPaypalPayment($paypalPaymentTransfer->getIdPaypalPaymentOrFail()),
                    );
                }

                return $paypalPaymentTransfer;
            },
        );
    }
}
