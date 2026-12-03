<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Block\Adminhtml\Customer;

use Hryvinskyi\CustomerSignInAdminUi\ViewModel\SignInMethods;
use Magento\Backend\Block\Template;
use Magento\Ui\Component\Layout\Tabs\TabInterface;

/**
 * The Sign-in methods tab of an existing customer's page
 *
 * The tab is rendered with the page, not loaded later, and is left out of the page of a customer being created.
 */
class SignInMethodsTab extends Template implements TabInterface
{
    /**
     * Get the id of the customer whose page this is
     *
     * @return int|null Null on the page of a customer being created
     */
    public function getCustomerId(): ?int
    {
        $id = $this->getRequest()->getParam('id');

        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    /**
     * Get what the tab shows of the customer's sign-in methods
     *
     * @return SignInMethods
     */
    public function getSignInMethods(): SignInMethods
    {
        $viewModel = $this->getData('view_model');
        if (!$viewModel instanceof SignInMethods) {
            throw new \LogicException(
                sprintf('The tab is configured without its %s view model.', SignInMethods::class)
            );
        }

        return $viewModel;
    }

    /**
     * @inheritDoc
     */
    public function getTabLabel(): string
    {
        return __('Sign-in methods')->render();
    }

    /**
     * @inheritDoc
     */
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    /**
     * @inheritDoc
     */
    public function getTabClass(): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function getTabUrl(): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function isAjaxLoaded(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function canShowTab(): bool
    {
        return $this->getCustomerId() !== null;
    }

    /**
     * @inheritDoc
     */
    public function isHidden(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    protected function _toHtml(): string
    {
        return $this->canShowTab() ? parent::_toHtml() : '';
    }
}
