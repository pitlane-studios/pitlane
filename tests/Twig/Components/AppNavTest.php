<?php

declare(strict_types=1);

/*
 * This file is part of Pitlane.
 *
 * (c) Maxime Valin
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Twig\Components;

use App\Security\Voter\UserVoter;
use App\Twig\Components\AppNav;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class AppNavTest extends TestCase
{
    public function test_an_operator_only_sees_the_servers_link(): void
    {
        $appNav = $this->makeNav(granted: false, route: 'app_dashboard_index');

        self::assertSame(
            [['label' => 'Servers', 'route' => 'app_dashboard_index', 'current' => true]],
            $this->normalize($appNav),
        );
    }

    public function test_the_users_link_is_gated_by_the_user_list_attribute(): void
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects(self::once())->method('isGranted')->with(UserVoter::LIST)->willReturn(false);

        new AppNav($authorizationChecker, new RequestStack())->getLinks();
    }

    public function test_an_owner_or_admin_sees_servers_then_users(): void
    {
        $appNav = $this->makeNav(granted: true, route: 'app_account_edit');

        self::assertSame(
            [
                ['label' => 'Servers', 'route' => 'app_dashboard_index', 'current' => false],
                ['label' => 'Users', 'route' => 'app_user_index', 'current' => false],
            ],
            $this->normalize($appNav),
        );
    }

    #[DataProvider('currentRouteProvider')]
    public function test_the_current_flag_follows_the_route(string $route, bool $serversCurrent, bool $usersCurrent): void
    {
        $appNav = $this->makeNav(granted: true, route: $route);

        self::assertSame(
            [
                ['label' => 'Servers', 'route' => 'app_dashboard_index', 'current' => $serversCurrent],
                ['label' => 'Users', 'route' => 'app_user_index', 'current' => $usersCurrent],
            ],
            $this->normalize($appNav),
        );
    }

    /**
     * @return iterable<string, array{string, bool, bool}>
     */
    public static function currentRouteProvider(): iterable
    {
        yield 'dashboard' => ['app_dashboard_index', true, false];
        yield 'server show' => ['app_server_show', true, false];
        yield 'server edit' => ['app_server_edit', true, false];
        yield 'server new' => ['app_server_new', true, false];
        yield 'user index' => ['app_user_index', false, true];
        yield 'user edit' => ['app_user_edit', false, true];
        yield 'account' => ['app_account_edit', false, false];
        yield 'login' => ['app_login', false, false];
        yield 'prefix must start the name' => ['x_app_server_show', false, false];
    }

    public function test_no_link_is_current_without_a_request(): void
    {
        $authorizationChecker = self::createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn(true);

        self::assertSame(
            [
                ['label' => 'Servers', 'route' => 'app_dashboard_index', 'current' => false],
                ['label' => 'Users', 'route' => 'app_user_index', 'current' => false],
            ],
            $this->normalize(new AppNav($authorizationChecker, new RequestStack())),
        );
    }

    private function makeNav(bool $granted, string $route): AppNav
    {
        $authorizationChecker = self::createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn($granted);

        $request = new Request();
        $request->attributes->set('_route', $route);

        $requestStack = new RequestStack();
        $requestStack->push($request);

        return new AppNav($authorizationChecker, $requestStack);
    }

    /**
     * @return list<array{label: string, route: string, current: bool}>
     */
    private function normalize(AppNav $appNav): array
    {
        return array_map(
            static fn (array $link): array => ['label' => $link['label']->getMessage(), 'route' => $link['route'], 'current' => $link['current']],
            $appNav->getLinks(),
        );
    }
}
