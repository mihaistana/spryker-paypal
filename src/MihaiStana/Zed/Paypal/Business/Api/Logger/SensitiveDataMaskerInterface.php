<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Logger;

interface SensitiveDataMaskerInterface
{
    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    public function mask(array $data): array;
}
