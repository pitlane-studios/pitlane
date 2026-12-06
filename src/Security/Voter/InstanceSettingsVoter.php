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

namespace App\Security\Voter;

use App\Entity\User;
use App\Enum\UserRole;
use Override;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Only the owner may change the instance settings. Reading the non-secret ones (community name,
 * language, address) needs no attribute: every page already requires a signed-in user.
 *
 * @extends Voter<string, null>
 */
final class InstanceSettingsVoter extends Voter
{
    public const string EDIT = 'INSTANCE_SETTINGS_EDIT';

    #[Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::EDIT === $attribute && null === $subject;
    }

    #[Override]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $actor = $token->getUser();

        return $actor instanceof User && UserRole::Owner === $actor->getRole();
    }
}
