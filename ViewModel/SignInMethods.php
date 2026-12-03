<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\ViewModel;

use Hryvinskyi\CustomerSignIn\Api\AclResourcesInterface;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Helper\PostHelper;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the customer's Sign-in methods tab shows, and what its remove buttons post
 *
 * A factor of a method no installed module contributes any more is shown under its method code. The recovery codes
 * have no remove button of their own: they go with the customer's last second-step method, or with "Remove all".
 * Dates are shown in the admin's locale and the store's time zone.
 */
class SignInMethods implements ArgumentInterface
{
    /**
     * @param CustomerFactorsInterface $factors
     * @param SignInMethodPoolInterface $methods
     * @param AuthorizationInterface $authorization
     * @param TimezoneInterface $timezone
     * @param UrlInterface $urls
     * @param PostHelper $postHelper
     */
    public function __construct(
        private readonly CustomerFactorsInterface $factors,
        private readonly SignInMethodPoolInterface $methods,
        private readonly AuthorizationInterface $authorization,
        private readonly TimezoneInterface $timezone,
        private readonly UrlInterface $urls,
        private readonly PostHelper $postHelper
    ) {
    }

    /**
     * The customer's factors, in the order they were added
     *
     * @param int $customerId
     * @return list<array{
     *     factorId: int,
     *     method: string,
     *     name: string,
     *     added: string,
     *     lastUsed: string|null,
     *     removable: bool
     * }>
     */
    public function factors(int $customerId): array
    {
        $methods = $this->methods->all();
        $rows = [];
        foreach ($this->factors->listFor($customerId) as $factor) {
            $method = $methods[$factor->getMethodCode()] ?? null;
            $lastUsedAt = $factor->getLastUsedAt();
            $rows[] = [
                'factorId' => $factor->getFactorId(),
                'method' => $method === null ? $factor->getMethodCode() : $method->getLabel(),
                'name' => $factor->getLabel(),
                'added' => $this->date($factor->getCreatedAt()),
                'lastUsed' => $lastUsedAt === null ? null : $this->date($lastUsedAt),
                'removable' => !$this->isRecovery($method),
            ];
        }

        return $rows;
    }

    /**
     * Whether the signed-in admin may remove the customer's sign-in methods
     *
     * @return bool
     */
    public function canManage(): bool
    {
        return $this->authorization->isAllowed(AclResourcesInterface::MANAGE_FACTORS);
    }

    /**
     * What the remove button of one factor posts, for the page's data-post handler
     *
     * @param int $customerId
     * @param int $factorId
     * @return string
     */
    public function removeAction(int $customerId, int $factorId): string
    {
        return $this->postHelper->getPostData($this->urls->getUrl('customersignin/factor/remove'), [
            'customer_id' => $customerId,
            'factor_id' => $factorId,
            'confirmation' => true,
            'confirmationMessage' => __(
                'Remove this sign-in method? When change notifications are on, the customer gets an email that a'
                . ' store administrator removed it.'
            )->render(),
        ]);
    }

    /**
     * What the button that removes every factor posts, for the page's data-post handler
     *
     * @param int $customerId
     * @return string
     */
    public function removeAllAction(int $customerId): string
    {
        return $this->postHelper->getPostData($this->urls->getUrl('customersignin/factor/removeAll'), [
            'customer_id' => $customerId,
            'confirmation' => true,
            'confirmationMessage' => __(
                'Remove every sign-in method of this customer, the recovery codes included? The customer then signs'
                . ' in with their password alone. When change notifications are on, they get an email about each'
                . ' removed method.'
            )->render(),
        ]);
    }

    /**
     * Whether a factor's method is the recovery codes, which go only with the last second-step method
     *
     * @param SignInMethodInterface|null $method
     * @return bool
     */
    private function isRecovery(?SignInMethodInterface $method): bool
    {
        return $method !== null && in_array(SignInRole::Recovery, $method->getRoles(), true);
    }

    /**
     * A moment in the admin's locale and the store's time zone
     *
     * @param \DateTimeImmutable $moment
     * @return string
     */
    private function date(\DateTimeImmutable $moment): string
    {
        return $this->timezone->formatDateTime($moment, \IntlDateFormatter::MEDIUM, \IntlDateFormatter::SHORT);
    }
}
