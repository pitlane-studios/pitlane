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

namespace App\Repository;

use App\Entity\InstanceSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Override;

/**
 * @extends ServiceEntityRepository<InstanceSettings>
 */
class InstanceSettingsRepository extends ServiceEntityRepository implements InstanceSettingsRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InstanceSettings::class);
    }

    #[Override]
    public function findSingleton(): ?InstanceSettings
    {
        return $this->find(InstanceSettings::SINGLETON_ID);
    }

    #[Override]
    public function save(InstanceSettings $instanceSettings): void
    {
        $this->getEntityManager()->persist($instanceSettings);
        $this->getEntityManager()->flush();
    }
}
