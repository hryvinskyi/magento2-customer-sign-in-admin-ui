<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Controller\Adminhtml\Customer;

use Hryvinskyi\CustomerSignIn\Api\AclResourcesInterface;
use Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture\SignInMethodsBackendCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The customer page: its Sign-in methods tab lists the customer's factors to every role that opens the page, and
 * offers the remove buttons only to a role that may manage sign-in methods
 *
 * The parent class's two access tests are this class's two tests: the customer page opens whatever the role may do
 * with sign-in methods, so what a role without the permission loses is the remove buttons.
 */
#[AppArea('adminhtml')]
#[DbIsolation(true)]
#[DataFixture(CustomerFixture::class, as: 'customer')]
class SignInMethodsTabTest extends SignInMethodsBackendCase
{
    /**
     * The hook every remove button of the tab carries
     */
    private const REMOVE_BUTTON = 'customer-sign-in-remove';

    /**
     * @var string
     */
    protected $resource = AclResourcesInterface::MANAGE_FACTORS;

    /**
     * @var string
     */
    protected $uri = 'backend/customer/index/edit/id/';

    /**
     * A role that may manage sign-in methods sees the customer's factor with the remove buttons
     *
     * @return void
     */
    public function testAclHasAccess(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrol($customerId, 'Kitchen tablet');

        $this->dispatch($this->uri . $customerId);

        $body = $this->httpResponse()->getBody();
        self::assertStringContainsString('Kitchen tablet', $body);
        self::assertStringContainsString(self::REMOVE_BUTTON, $body);
    }

    /**
     * A role that may not manage sign-in methods sees the customer's factor and no remove button
     *
     * @return void
     */
    public function testAclNoAccess(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrol($customerId, 'Kitchen tablet');
        $this->denyToSignedInRole(AclResourcesInterface::MANAGE_FACTORS);

        $this->dispatch($this->uri . $customerId);

        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        $body = $this->httpResponse()->getBody();
        self::assertStringContainsString('Kitchen tablet', $body);
        self::assertStringNotContainsString(self::REMOVE_BUTTON, $body);
    }
}
