<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Form;

use Generated\Shared\Transfer\PaypalPaymentTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig;
use Spryker\Yves\StepEngine\Dependency\Form\AbstractSubFormType;
use Spryker\Yves\StepEngine\Dependency\Form\SubFormInterface;
use Spryker\Yves\StepEngine\Dependency\Form\SubFormProviderNameInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The buyer enters nothing in the shop: payment details are collected on the PayPal page.
 */
class PaypalSubForm extends AbstractSubFormType implements SubFormInterface, SubFormProviderNameInterface
{
    protected const string TEMPLATE_PATH_PAYPAL = 'Paypal/paypal';

    public function getName(): string
    {
        return PaypalConfig::PAYMENT_METHOD_PAYPAL;
    }

    public function getPropertyPath(): string
    {
        return PaypalConfig::PAYMENT_METHOD_PAYPAL;
    }

    public function getProviderName(): string
    {
        return PaypalConfig::PAYMENT_PROVIDER_NAME;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults(['data_class' => PaypalPaymentTransfer::class])
            ->setDefined(static::OPTIONS_FIELD_NAME);
    }

    protected function getTemplatePath(): string
    {
        return static::TEMPLATE_PATH_PAYPAL;
    }
}
