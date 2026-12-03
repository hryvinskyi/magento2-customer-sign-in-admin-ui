<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Magento\User\Model\User;

/**
 * An admin request to a page or an action of the customer's sign-in methods, with the enforcing test method installed
 * and the e-mails sent during the test captured
 *
 * Permissions a test takes away from the signed-in admin's role are given back after it, so the next test of the
 * process starts with the role's own.
 */
abstract class SignInMethodsBackendCase extends AbstractBackendController
{
    /**
     * @var TestMethods
     */
    private TestMethods $methods;

    /**
     * @var SentMails
     */
    protected SentMails $mails;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->methods = TestMethods::install();
        $this->mails = SentMails::capture();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        $this->mails->stop();
        $this->methods->restore();
        Container::get(AclBuilder::class)->resetRuntimeAcl();
        parent::tearDown();
    }

    /**
     * Enrol a factor of the enforcing test method for a customer
     *
     * @param int $customerId
     * @param string $label
     * @return FactorInterface
     */
    protected function enrol(int $customerId, string $label): FactorInterface
    {
        return Container::get(FactorEnrolmentInterface::class)
            ->enrol($customerId, EnforcingTestMethod::CODE, $label, new NoMethodData())
            ->getFactor();
    }

    /**
     * @return CustomerFactorsInterface
     */
    protected function factors(): CustomerFactorsInterface
    {
        return Container::get(CustomerFactorsInterface::class);
    }

    /**
     * Post a form to an address, as the browser does when a button of the tab is pressed
     *
     * @param string $uri
     * @param array<string, string> $fields
     * @return void
     */
    protected function post(string $uri, array $fields): void
    {
        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($fields);
        $this->dispatch($uri);
    }

    /**
     * @return HttpResponse
     */
    protected function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }

    /**
     * Take a permission away from the role of the signed-in admin for the rest of the test
     *
     * @param string $resource
     * @return void
     */
    protected function denyToSignedInRole(string $resource): void
    {
        $user = $this->_auth->getUser();
        self::assertInstanceOf(User::class, $user);
        Container::get(AclBuilder::class)->getAcl()->deny($user->getRoles(), $resource);
    }
}
