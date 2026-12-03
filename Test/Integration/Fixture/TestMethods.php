<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignIn\Model\CustomerFactors;
use Hryvinskyi\CustomerSignIn\Model\FactorEnrolment;
use Hryvinskyi\CustomerSignIn\Model\SecondStepRequirement;
use Hryvinskyi\CustomerSignIn\Model\Method\RecoveryMethod;
use Hryvinskyi\CustomerSignIn\Model\MethodPool;
use Hryvinskyi\CustomerSignIn\Model\Notification\EmailFactorChangeNotifier;
use Hryvinskyi\CustomerSignIn\Model\RecoveryCodes;
use Hryvinskyi\CustomerSignIn\Model\SignInFlow;
use Hryvinskyi\CustomerSignIn\Model\VerificationGate;
use Hryvinskyi\CustomerSignInAdminUi\ViewModel\SignInMethods;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * Gives the test application's method pool the recovery codes and the enforcing test method
 *
 * The pool, and every service that holds it, is shared by the whole process: they are dropped when the test pool goes
 * in and again by restore(), so the next test builds them from the application's own wiring.
 */
class TestMethods
{
    /**
     * Services that hold the method pool, directly or through another of them
     */
    private const HOLDERS = [
        MethodPool::class,
        CustomerFactors::class,
        FactorEnrolment::class,
        SecondStepRequirement::class,
        RecoveryCodes::class,
        EmailFactorChangeNotifier::class,
        SignInFlow::class,
        VerificationGate::class,
        SignInMethods::class,
    ];

    /**
     * Put the test pool in
     *
     * @return self
     */
    public static function install(): self
    {
        $objects = self::objects();
        self::forget($objects);
        $pool = $objects->create(MethodPool::class, [
            'methods' => [
                'recovery' => $objects->get(RecoveryMethod::class),
                EnforcingTestMethod::CODE => $objects->get(EnforcingTestMethod::class),
            ],
        ]);
        $objects->addSharedInstance($pool, MethodPool::class);

        return new self();
    }

    /**
     * Take the test pool out
     *
     * @return void
     */
    public function restore(): void
    {
        self::forget(self::objects());
    }

    /**
     * @param ObjectManager $objects
     * @return void
     */
    private static function forget(ObjectManager $objects): void
    {
        foreach (self::HOLDERS as $holder) {
            $objects->removeSharedInstance($holder);
        }
    }

    /**
     * @return ObjectManager
     */
    private static function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }

        return $objects;
    }
}
