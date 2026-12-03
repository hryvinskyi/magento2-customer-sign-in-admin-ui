<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorDataWriterInterface;

/**
 * The test method keeps no data of its own beside the factor
 */
class NoMethodData implements FactorDataWriterInterface
{
    /**
     * @inheritDoc
     */
    public function write(FactorInterface $factor): void
    {
    }
}
