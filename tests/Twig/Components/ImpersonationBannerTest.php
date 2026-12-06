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

use App\Entity\User;
use App\Enum\UserRole;
use App\Twig\Components\ImpersonationBanner;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class ImpersonationBannerTest extends TestCase
{
    public function test_there_is_no_impersonator_without_a_token(): void
    {
        self::assertNull(new ImpersonationBanner(new TokenStorage())->getImpersonator());
    }

    public function test_there_is_no_impersonator_with_a_plain_token(): void
    {
        $user = new User('owner@pitlane.test', UserRole::Owner);

        self::assertNull($this->banner(new UsernamePasswordToken($user, 'main', $user->getRoles()))->getImpersonator());
    }

    public function test_the_original_user_is_the_impersonator(): void
    {
        $owner = new User('owner@pitlane.test', UserRole::Owner);
        $operator = new User('operator@pitlane.test', UserRole::Operator);
        $token = new SwitchUserToken($operator, 'main', $operator->getRoles(), new UsernamePasswordToken($owner, 'main', $owner->getRoles()));

        self::assertSame($owner, $this->banner($token)->getImpersonator());
    }

    public function test_an_original_user_that_is_not_an_app_user_is_ignored(): void
    {
        $operator = new User('operator@pitlane.test', UserRole::Operator);
        $original = new InMemoryUser('system', null, ['ROLE_OWNER']);
        $token = new SwitchUserToken($operator, 'main', $operator->getRoles(), new UsernamePasswordToken($original, 'main', $original->getRoles()));

        self::assertNull($this->banner($token)->getImpersonator());
    }

    private function banner(TokenInterface $token): ImpersonationBanner
    {
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken($token);

        return new ImpersonationBanner($tokenStorage);
    }
}
