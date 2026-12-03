<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Model;

use Magento\Framework\Message\ManagerInterface;

/**
 * Tells the admin how a removal of a customer's sign-in methods ended
 *
 * The sentences are written for the admin; the refusals the sign-in engine raises speak to the customer, so they are
 * never shown here as they are.
 */
class RemovalNotices
{
    /**
     * @param ManagerInterface $messages
     */
    public function __construct(private readonly ManagerInterface $messages)
    {
    }

    /**
     * The request named no customer
     *
     * @return void
     */
    public function noCustomer(): void
    {
        $this->messages->addErrorMessage(
            __('We can\'t find the customer whose sign-in methods you want to remove.')->render()
        );
    }

    /**
     * The request named no sign-in method, or one the customer does not have
     *
     * @return void
     */
    public function noSuchMethod(): void
    {
        $this->messages->addErrorMessage(
            __('This customer has no such sign-in method. It may have been removed already.')->render()
        );
    }

    /**
     * The request named the recovery codes, which cannot be removed on their own
     *
     * @return void
     */
    public function recoveryCodesAlone(): void
    {
        $this->messages->addErrorMessage(
            __('Recovery codes go with the customer\'s last second-step method. They cannot be removed on their own.')
                ->render()
        );
    }

    /**
     * One sign-in method was removed
     *
     * @return void
     */
    public function removed(): void
    {
        $this->messages->addSuccessMessage(
            __('The sign-in method was removed. When change notifications are on, the customer gets an email'
                . ' about it.')->render()
        );
    }

    /**
     * Every sign-in method was removed
     *
     * @return void
     */
    public function allRemoved(): void
    {
        $this->messages->addSuccessMessage(
            __('Every sign-in method of the customer was removed. The customer now signs in with their password'
                . ' alone. When change notifications are on, they get an email about each removed method.')->render()
        );
    }
}
