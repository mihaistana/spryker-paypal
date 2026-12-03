<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Api\Logger;

class SensitiveDataMasker implements SensitiveDataMaskerInterface
{
    protected const string MASK = '***';

    /**
     * @param list<string> $sensitiveKeyParts
     */
    public function __construct(protected array $sensitiveKeyParts)
    {
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    public function mask(array $data): array
    {
        $maskedData = [];

        foreach ($data as $key => $value) {
            $maskedData[$key] = $this->maskValue((string)$key, $value);
        }

        return $maskedData;
    }

    protected function maskValue(string $key, mixed $value): mixed
    {
        if ($this->isSensitiveKey($key)) {
            return static::MASK;
        }

        if (is_array($value)) {
            return $this->mask($value);
        }

        return $value;
    }

    protected function isSensitiveKey(string $key): bool
    {
        $normalizedKey = strtolower($key);

        foreach ($this->sensitiveKeyParts as $sensitiveKeyPart) {
            if (str_contains($normalizedKey, $sensitiveKeyPart)) {
                return true;
            }
        }

        return false;
    }
}
