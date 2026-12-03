<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The methods the test installs
 */
class MethodPoolFake implements SignInMethodPoolInterface
{
    /**
     * @var array<string, SignInMethodInterface>
     */
    private array $methods = [];

    /**
     * @param SignInMethodInterface ...$methods
     */
    public function __construct(SignInMethodInterface ...$methods)
    {
        foreach ($methods as $method) {
            $this->methods[$method->getCode()] = $method;
        }
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): SignInMethodInterface
    {
        return $this->methods[$code] ?? throw new NoSuchEntityException(__('No such method.'));
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return $this->methods;
    }
}
