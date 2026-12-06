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
use Doctrine\DBAL\Types\Types;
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
    public function insertDefaultsIfMissing(): void
    {
        $defaults = new InstanceSettings();

        $this->getEntityManager()->getConnection()->executeStatement(
            \sprintf(
                <<<'SQL'
                    INSERT INTO instance_settings (id, community_name, default_locale, timezone, status_page_enabled, smtp_encryption)
                    VALUES (%d, :community_name, :default_locale, :timezone, :status_page_enabled, :smtp_encryption)
                    ON CONFLICT (id) DO NOTHING
                    SQL,
                InstanceSettings::SINGLETON_ID,
            ),
            [
                'community_name' => $defaults->getCommunityName(),
                'default_locale' => $defaults->getDefaultLocale(),
                'timezone' => $defaults->getTimezone(),
                'status_page_enabled' => $defaults->isStatusPageEnabled(),
                'smtp_encryption' => $defaults->getSmtpEncryption()->value,
            ],
            ['status_page_enabled' => Types::BOOLEAN],
        );
    }

    #[Override]
    public function save(InstanceSettings $instanceSettings): void
    {
        $this->getEntityManager()->persist($instanceSettings);
        $this->getEntityManager()->flush();
    }
}
