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
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Removes every sign-in method of a customer, the recovery codes included, to a role that may manage them
 *
 * When change notifications are on, the customer gets an email about each removed method, saying a store
 * administrator removed it. The admin is taken back to the customer's page.
 */
class RemoveAll extends Action implements HttpPostActionInterface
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
     * Remove the sign-in methods of the customer the request names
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

        $this->enrolment->removeAll((int) $customerId, RemovalActor::Admin);
        $this->notices->allRemoved();

        return $redirect->setPath('customer/index/edit', ['id' => (int) $customerId]);
    }
}
