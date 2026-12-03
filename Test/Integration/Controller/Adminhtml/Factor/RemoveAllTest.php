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
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * "Remove all" on the customer's Sign-in methods tab: every factor of the customer goes, their sign-in needs no second
 * step any more, and they are told by e-mail that a store administrator removed each method
 *
 * The parent class's access tests post to the action: a role with the permission to manage sign-in methods reaches
 * it, and a role without it is refused.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
class RemoveAllTest extends SignInMethodsBackendCase
{
    /**
     * @var string
     */
    protected $resource = AclResourcesInterface::MANAGE_FACTORS;

    /**
     * @var string
     */
    protected $uri = 'backend/customersignin/factor/removeAll';

    /**
     * @var string
     */
    protected $httpMethod = 'POST';

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testRemoveAllTakesEveryFactorAwayAndTellsTheCustomerAnAdministratorDidIt(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrol($customerId, 'Work phone');
        $this->enrol($customerId, 'Home tablet');
        self::assertTrue($this->factors()->requiresVerification($customerId));
        $this->mails->forget();

        $this->post($this->uri, ['customer_id' => (string) $customerId]);

        self::assertSame([], $this->factors()->listFor($customerId));
        self::assertFalse($this->factors()->requiresVerification($customerId));
        self::assertCount(2, $this->mails->messages);
        foreach ($this->mails->messages as $message) {
            self::assertSame([Container::fixtureEmail('customer')], SentMails::recipients($message));
            self::assertStringContainsString('removed by a store administrator', SentMails::text($message));
        }
        $this->assertRedirect(self::stringContains('customer/index/edit/id/' . $customerId));
    }
}
