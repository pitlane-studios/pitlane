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

namespace App\Twig\Components;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * The Daytona Blue band shown while the owner views Pitlane as another account, with the one-click
 * way out.
 */
#[AsTwigComponent]
final readonly class ImpersonationBanner
{
    public function __construct(private TokenStorageInterface $tokenStorage)
    {
    }

    /**
     * The account that started the impersonation, or null when nobody is impersonating.
     */
    public function getImpersonator(): ?User
    {
        $token = $this->tokenStorage->getToken();
        if (!$token instanceof SwitchUserToken) {
            return null;
        }

        $impersonator = $token->getOriginalToken()->getUser();

        return $impersonator instanceof User ? $impersonator : null;
    }
}
