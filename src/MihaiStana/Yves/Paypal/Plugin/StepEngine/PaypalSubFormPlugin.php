<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Yves\Paypal\Plugin\StepEngine;

use Spryker\Yves\Kernel\AbstractPlugin;
use Spryker\Yves\StepEngine\Dependency\Form\StepEngineFormDataProviderInterface;
use Spryker\Yves\StepEngine\Dependency\Form\SubFormInterface;
use Spryker\Yves\StepEngine\Dependency\Plugin\Form\SubFormPluginInterface;

/**
 * @method \MihaiStana\Yves\Paypal\PaypalFactory getFactory()
 */
class PaypalSubFormPlugin extends AbstractPlugin implements SubFormPluginInterface
{
    /**
     * {@inheritDoc}
     * - Adds the PayPal payment method to the checkout payment step.
     *
     * @api
     */
    public function createSubForm(): SubFormInterface
    {
        return $this->getFactory()->createPaypalSubForm();
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function createSubFormDataProvider(): StepEngineFormDataProviderInterface
    {
        return $this->getFactory()->createPaypalSubFormDataProvider();
    }
}
