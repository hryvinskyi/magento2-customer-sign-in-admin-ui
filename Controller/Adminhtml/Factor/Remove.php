<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Controller\Adminhtml\Factor;

use Hryvinskyi\CustomerSignIn\Api\AclResourcesInterface;
use Hryvinskyi\CustomerSignInAdminUi\Model\RemovalNotices;
use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Removes one sign-in method of a customer, to a role that may manage them
 *
 * When change notifications are on, the customer gets an email saying a store administrator removed it. Removing
 * their last second-step method takes the recovery codes with it; the recovery codes cannot be removed on their own.
 * The admin is taken back to the customer's page.
 */
class Remove extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = AclResourcesInterface::MANAGE_FACTORS;

    /**
     * @param Context $context
     * @param FactorEnrolmentInterface $enrolment
     * @param RemovalNotices $notices
     */
    public function __construct(
        Context $context,
        private readonly FactorEnrolmentInterface $enrolment,
        private readonly RemovalNotices $notices
    ) {
        parent::__construct($context);
    }

    /**
     * Remove the sign-in method the request names, of the customer it names
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $redirect = $this->resultRedirectFactory->create();
        $customerId = $this->getRequest()->getParam('customer_id');
        if (!is_numeric($customerId) || (int) $customerId < 1) {
            $this->notices->noCustomer();

            return $redirect->setPath('customer/index/index');
        }
        $redirect->setPath('customer/index/edit', ['id' => (int) $customerId]);
        $factorId = $this->getRequest()->getParam('factor_id');
        if (!is_numeric($factorId)) {
            $this->notices->noSuchMethod();

            return $redirect;
        }

        try {
            $this->enrolment->remove((int) $customerId, (int) $factorId, RemovalActor::Admin);
        } catch (NoSuchEntityException) {
            $this->notices->noSuchMethod();

            return $redirect;
        } catch (SignInRefusedException) {
            $this->notices->recoveryCodesAlone();

            return $redirect;
        }
        $this->notices->removed();

        return $redirect;
    }
}
