<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture;

use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * The test application's services, typed, and the customers its data fixtures made
 */
class Container
{
    /**
     * The shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public static function get(string $type): object
    {
        $object = Bootstrap::getObjectManager()->get($type);
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }

    /**
     * The id of a customer a data fixture made
     *
     * @param string $name The name the fixture was stored under
     * @return int
     */
    public static function fixtureId(string $name): int
    {
        $id = self::fixture($name)->getId();
        if (!is_numeric($id)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no entity with an id.', $name));
        }

        return (int) $id;
    }

    /**
     * The e-mail address of a customer a data fixture made
     *
     * @param string $name The name the fixture was stored under
     * @return string
     */
    public static function fixtureEmail(string $name): string
    {
        $email = self::fixture($name)->getData('email');
        if (!is_string($email)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no customer with an e-mail.', $name));
        }

        return $email;
    }

    /**
     * @param string $name
     * @return AbstractModel
     */
    private static function fixture(string $name): AbstractModel
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        if (!$entity instanceof AbstractModel) {
            throw new \LogicException(sprintf('The data fixture "%s" made no entity.', $name));
        }

        return $entity;
    }
}
