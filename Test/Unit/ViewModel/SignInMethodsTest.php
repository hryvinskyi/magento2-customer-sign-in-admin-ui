<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInAdminUi\Test\Unit\ViewModel;

use Hryvinskyi\CustomerSignInAdminUi\Test\Unit\Fake\CustomerFactorsFake;
use Hryvinskyi\CustomerSignInAdminUi\Test\Unit\Fake\FactorFake;
use Hryvinskyi\CustomerSignInAdminUi\Test\Unit\Fake\MethodFake;
use Hryvinskyi\CustomerSignInAdminUi\Test\Unit\Fake\MethodPoolFake;
use Hryvinskyi\CustomerSignInAdminUi\ViewModel\SignInMethods;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Helper\PostHelper;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\Url\Helper\Data as UrlHelper;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the Sign-in methods tab shows of a customer's factors, and what its remove buttons post
 */
class SignInMethodsTest extends TestCase
{
    private const CUSTOMER_ID = 7;

    public function testAFactorShowsItsMethodItsNameAndWhenItWasAddedAndLastUsedInTheAdminsFormat(): void
    {
        $viewModel = $this->viewModel(
            [$this->factor(11, 'app', 'My phone', '2026-11-01 09:30', '2026-11-20 18:05')],
            new MethodFake('app', 'Authenticator app', [SignInRole::Verification, SignInRole::Enforcement])
        );

        self::assertSame(
            [[
                'factorId' => 11,
                'method' => 'Authenticator app',
                'name' => 'My phone',
                'added' => 'formatted 2026-11-01 09:30',
                'lastUsed' => 'formatted 2026-11-20 18:05',
                'removable' => true,
            ]],
            $viewModel->factors(self::CUSTOMER_ID)
        );
    }

    public function testAFactorThatNeverFinishedASignInHasNoLastUsedDate(): void
    {
        $viewModel = $this->viewModel(
            [$this->factor(11, 'app', 'My phone', '2026-11-01 09:30', null)],
            new MethodFake('app', 'Authenticator app', [SignInRole::Verification, SignInRole::Enforcement])
        );

        self::assertNull($viewModel->factors(self::CUSTOMER_ID)[0]['lastUsed']);
    }

    public function testAFactorOfAMethodNoInstalledModuleContributesShowsTheMethodCode(): void
    {
        $viewModel = $this->viewModel([$this->factor(11, 'retired_method', 'Old key', '2026-11-01 09:30', null)]);

        self::assertSame('retired_method', $viewModel->factors(self::CUSTOMER_ID)[0]['method']);
    }

    /**
     * @param list<SignInRole>|null $roles The roles of the factor's method; null when no installed module has it
     * @param bool $removable
     * @return void
     */
    #[DataProvider('removability')]
    public function testOnlyTheRecoveryCodesCannotBeRemovedOnTheirOwn(?array $roles, bool $removable): void
    {
        $methods = $roles === null ? [] : [new MethodFake('method', 'Method', $roles)];
        $viewModel = $this->viewModel([$this->factor(11, 'method', 'Mine', '2026-11-01 09:30', null)], ...$methods);

        self::assertSame($removable, $viewModel->factors(self::CUSTOMER_ID)[0]['removable']);
    }

    /**
     * @return array<string, array{list<SignInRole>|null, bool}>
     */
    public static function removability(): array
    {
        return [
            'recovery codes go with the last second-step method' => [[SignInRole::Recovery], false],
            'a method that answers a second step' => [[SignInRole::Verification, SignInRole::Enforcement], true],
            'a method no installed module contributes' => [null, true],
        ];
    }

    public function testTheRemoveButtonPostsTheCustomerAndTheFactorToTheRemoveAddressAfterAConfirmation(): void
    {
        $post = $this->decoded($this->viewModel([])->removeAction(self::CUSTOMER_ID, 11));

        self::assertSame('https://admin.test/customersignin/factor/remove', $post['action']);
        self::assertSame(self::CUSTOMER_ID, $post['data']['customer_id']);
        self::assertSame(11, $post['data']['factor_id']);
        self::assertTrue($post['data']['confirmation']);
        self::assertNotSame('', $post['data']['confirmationMessage']);
    }

    public function testTheRemoveAllButtonPostsTheCustomerToTheRemoveAllAddressAfterAConfirmation(): void
    {
        $post = $this->decoded($this->viewModel([])->removeAllAction(self::CUSTOMER_ID));

        self::assertSame('https://admin.test/customersignin/factor/removeAll', $post['action']);
        self::assertSame(self::CUSTOMER_ID, $post['data']['customer_id']);
        self::assertArrayNotHasKey('factor_id', $post['data']);
        self::assertTrue($post['data']['confirmation']);
        self::assertNotSame('', $post['data']['confirmationMessage']);
    }

    /**
     * @param list<FactorInterface> $factors
     * @param SignInMethodInterface ...$methods
     * @return SignInMethods
     */
    private function viewModel(array $factors, SignInMethodInterface ...$methods): SignInMethods
    {
        $timezone = $this->createStub(TimezoneInterface::class);
        $timezone->method('formatDateTime')->willReturnCallback(
            static fn (mixed $date): string => 'formatted '
                . ($date instanceof \DateTimeInterface ? $date->format('Y-m-d H:i') : 'now')
        );
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static fn (mixed $route = null): string => 'https://admin.test/' . (is_string($route) ? $route : '')
        );
        $urlHelper = $this->createStub(UrlHelper::class);
        $urlHelper->method('getEncodedUrl')->willReturn('encoded');

        return new SignInMethods(
            new CustomerFactorsFake($factors),
            new MethodPoolFake(...$methods),
            $this->createStub(AuthorizationInterface::class),
            $timezone,
            $urls,
            new PostHelper($this->createStub(Context::class), $urlHelper)
        );
    }

    /**
     * @param int $factorId
     * @param string $methodCode
     * @param string $label
     * @param string $createdAt
     * @param string|null $lastUsedAt
     * @return FactorInterface
     */
    private function factor(
        int $factorId,
        string $methodCode,
        string $label,
        string $createdAt,
        ?string $lastUsedAt
    ): FactorInterface {
        $utc = new \DateTimeZone('UTC');

        return new FactorFake(
            $factorId,
            self::CUSTOMER_ID,
            $methodCode,
            $label,
            new \DateTimeImmutable($createdAt, $utc),
            $lastUsedAt === null ? null : new \DateTimeImmutable($lastUsedAt, $utc)
        );
    }

    /**
     * @param string $json
     * @return array{action: string, data: array<string, mixed>}
     */
    private function decoded(string $json): array
    {
        $post = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($post);
        self::assertIsString($post['action'] ?? null);
        self::assertIsArray($post['data'] ?? null);

        /** @var array{action: string, data: array<string, mixed>} $post */
        return $post;
    }
}
