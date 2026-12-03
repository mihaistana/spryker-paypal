<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Client\Paypal;

use MihaiStana\Client\Paypal\Zed\PaypalStub;
use MihaiStana\Client\Paypal\Zed\PaypalStubInterface;
use Spryker\Client\Kernel\AbstractFactory;
use Spryker\Client\ZedRequest\ZedRequestClientInterface;

class PaypalFactory extends AbstractFactory
{
    public function createZedStub(): PaypalStubInterface
    {
        return new PaypalStub($this->getZedRequestClient());
    }

    public function getZedRequestClient(): ZedRequestClientInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::CLIENT_ZED_REQUEST);
    }
}
