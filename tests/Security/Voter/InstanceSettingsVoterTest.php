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

namespace App\Tests\Security\Voter;

use App\Entity\InstanceSettings;
use App\Entity\User;
use App\Enum\UserRole;
use App\Security\Voter\InstanceSettingsVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class InstanceSettingsVoterTest extends TestCase
{
    #[DataProvider('edit_cases')]
    public function test_edit_by_role(UserRole $userRole, int $expected): void
    {
        $instanceSettingsVoter = new InstanceSettingsVoter();
        $user = new User('actor@pitlane.test', $userRole);
        $usernamePasswordToken = new UsernamePasswordToken($user, 'main', $user->getRoles());

        self::assertSame($expected, $instanceSettingsVoter->vote($usernamePasswordToken, null, [InstanceSettingsVoter::EDIT]));
    }

    /**
     * @return iterable<string, array{UserRole, int}>
     */
    public static function edit_cases(): iterable
    {
        yield 'owner' => [UserRole::Owner, VoterInterface::ACCESS_GRANTED];
        yield 'admin' => [UserRole::Admin, VoterInterface::ACCESS_DENIED];
        yield 'operator' => [UserRole::Operator, VoterInterface::ACCESS_DENIED];
    }

    public function test_edit_is_denied_to_an_anonymous_token(): void
    {
        $instanceSettingsVoter = new InstanceSettingsVoter();

        self::assertSame(VoterInterface::ACCESS_DENIED, $instanceSettingsVoter->vote(new NullToken(), null, [InstanceSettingsVoter::EDIT]));
    }

    public function test_edit_is_denied_to_a_non_entity_user(): void
    {
        $instanceSettingsVoter = new InstanceSettingsVoter();
        $inMemoryUser = new InMemoryUser('system', null, ['ROLE_OWNER']);
        $usernamePasswordToken = new UsernamePasswordToken($inMemoryUser, 'main', $inMemoryUser->getRoles());

        self::assertSame(VoterInterface::ACCESS_DENIED, $instanceSettingsVoter->vote($usernamePasswordToken, null, [InstanceSettingsVoter::EDIT]));
    }

    public function test_it_abstains_on_another_attribute(): void
    {
        $instanceSettingsVoter = new InstanceSettingsVoter();
        $user = new User('owner@pitlane.test', UserRole::Owner);
        $usernamePasswordToken = new UsernamePasswordToken($user, 'main', $user->getRoles());

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $instanceSettingsVoter->vote($usernamePasswordToken, null, ['SOMETHING_ELSE']));
    }

    public function test_it_abstains_on_a_non_null_subject(): void
    {
        $instanceSettingsVoter = new InstanceSettingsVoter();
        $user = new User('owner@pitlane.test', UserRole::Owner);
        $usernamePasswordToken = new UsernamePasswordToken($user, 'main', $user->getRoles());

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $instanceSettingsVoter->vote($usernamePasswordToken, new InstanceSettings(), [InstanceSettingsVoter::EDIT]));
    }
}
