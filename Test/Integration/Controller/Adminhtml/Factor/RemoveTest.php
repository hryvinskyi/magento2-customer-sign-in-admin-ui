<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Controller\Adminhtml\Factor;

use Hryvinskyi\CustomerSignIn\Api\AclResourcesInterface;
use Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture\SentMails;
use Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture\SignInMethodsBackendCase;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * "Remove" on one row of the customer's Sign-in methods tab: that factor of that customer goes, the others stay, and
 * the customer is told by e-mail that a store administrator removed it
 *
 * The parent class's access tests post to the action: a role with the permission to manage sign-in methods reaches
 * it, and a role without it is refused.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class RemoveTest extends SignInMethodsBackendCase
{
    /**
     * @var string
     */
    protected $resource = AclResourcesInterface::MANAGE_FACTORS;

    /**
     * @var string
     */
    protected $uri = 'backend/customersignin/factor/remove';

    /**
     * @var string
     */
    protected $httpMethod = 'POST';

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testRemoveTakesTheChosenFactorAwayAndKeepsTheOthers(): void
    {
        $customerId = Container::fixtureId('customer');
        $removed = $this->enrol($customerId, 'Work phone');
        $this->enrol($customerId, 'Home tablet');
        $this->mails->forget();

        $this->post($this->uri, [
            'customer_id' => (string) $customerId,
            'factor_id' => (string) $removed->getFactorId(),
        ]);

        $left = array_map(
            static fn (FactorInterface $factor): string => $factor->getLabel(),
            $this->factors()->listFor($customerId)
        );
        self::assertNotContains('Work phone', $left);
        self::assertContains('Home tablet', $left);
        self::assertCount(1, $this->mails->messages);
        $text = SentMails::text($this->mails->messages[0]);
        self::assertStringContainsString('Work phone', $text);
        self::assertStringContainsString('removed by a store administrator', $text);
        $this->assertRedirect(self::stringContains('customer/index/edit/id/' . $customerId));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheRecoveryCodesAloneAreNotRemovedAndTheAdminIsToldWhy(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrol($customerId, 'Work phone');
        $recovery = array_values(array_filter(
            $this->factors()->listFor($customerId),
            static fn (FactorInterface $factor): bool => $factor->getMethodCode() === 'recovery'
        ));
        self::assertCount(1, $recovery, 'Enrolling a second-step method created the recovery codes');

        $this->post($this->uri, [
            'customer_id' => (string) $customerId,
            'factor_id' => (string) $recovery[0]->getFactorId(),
        ]);

        self::assertCount(2, $this->factors()->listFor($customerId));
        $this->assertSessionMessages(self::equalTo([
            'Recovery codes go with the customer&#039;s last second-step method. They cannot be removed on their own.',
        ]));
        $this->assertRedirect(self::stringContains('customer/index/edit/id/' . $customerId));
    }
}
