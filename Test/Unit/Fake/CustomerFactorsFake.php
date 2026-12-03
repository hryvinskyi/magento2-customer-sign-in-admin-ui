<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The factors the test gives, each to the customer it names
 */
class CustomerFactorsFake implements CustomerFactorsInterface
{
    /**
     * @param list<FactorInterface> $factors
     */
    public function __construct(private readonly array $factors)
    {
    }

    /**
     * @inheritDoc
     */
    public function listFor(int $customerId): array
    {
        return array_values(array_filter(
            $this->factors,
            static fn (FactorInterface $factor): bool => $factor->getCustomerId() === $customerId
        ));
    }

    /**
     * @inheritDoc
     */
    public function get(int $customerId, int $factorId): FactorInterface
    {
        foreach ($this->listFor($customerId) as $factor) {
            if ($factor->getFactorId() === $factorId) {
                return $factor;
            }
        }

        throw new NoSuchEntityException(__('No such factor.'));
    }

    /**
     * @inheritDoc
     */
    public function requiresVerification(int $customerId): bool
    {
        return false;
    }
}
