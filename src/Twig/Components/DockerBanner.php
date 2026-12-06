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

use App\Service\DockerServiceInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Warns that the Docker daemon does not answer. Pages that depend on Docker (fleet, server pages)
 * ask for the full banner, which says server actions are disabled; the others keep the short one.
 */
#[AsTwigComponent]
final class DockerBanner
{
    public bool $full = false;

    public function __construct(private readonly DockerServiceInterface $dockerService)
    {
    }

    public function isReachable(): bool
    {
        return $this->dockerService->isReachable();
    }
}
