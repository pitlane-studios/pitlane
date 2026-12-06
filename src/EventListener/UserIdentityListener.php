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

namespace App\EventListener;

use App\DriverCode\DriverCodeGenerator;
use App\Entity\User;
use App\Repository\UserRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Events;

use function Symfony\Component\String\u;

/**
 * Guarantees every persisted user has a name and a unique driver code: a blank name falls back to
 * the e-mail's local part, a blank code is derived from the name, skipping codes already stored or
 * claimed by another user inserted in the same flush.
 */
#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: User::class)]
final readonly class UserIdentityListener
{
    public function __construct(private UserRepositoryInterface $userRepository)
    {
    }

    public function prePersist(User $user, PrePersistEventArgs $prePersistEventArgs): void
    {
        if ('' === trim($user->getName())) {
            $user->setName(
                u($user->getEmail())->before('@')->truncate(User::NAME_MAX_LENGTH)->toString(),
            );
        }

        if ('' !== $user->getDriverCode()) {
            return;
        }

        $pendingCodes = [];
        foreach ($prePersistEventArgs->getObjectManager()->getUnitOfWork()->getScheduledEntityInsertions() as $scheduledEntity) {
            if ($scheduledEntity instanceof User) {
                $pendingCodes[] = $scheduledEntity->getDriverCode();
            }
        }

        $user->setDriverCode(DriverCodeGenerator::derive(
            $user->getName(),
            fn (string $code): bool => \in_array($code, $pendingCodes, true) || $this->userRepository->driverCodeExists($code),
        ));
    }
}
