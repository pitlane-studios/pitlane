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

namespace App\Tests\Repository;

use App\Entity\InstanceSettings;
use App\Enum\SmtpEncryption;
use App\Repository\InstanceSettingsRepository;
use App\Tests\Support\ResetsDatabase;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class InstanceSettingsRepositoryTest extends KernelTestCase
{
    use ResetsDatabase;

    private EntityManagerInterface $entityManager;

    private InstanceSettingsRepository $instanceSettingsRepository;

    /**
     * @throws Exception
     */
    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->instanceSettingsRepository = self::getContainer()->get(InstanceSettingsRepository::class);

        $this->truncateInstanceSettings($this->entityManager);
    }

    public function test_find_singleton_is_null_on_an_empty_table(): void
    {
        self::assertNull($this->instanceSettingsRepository->findSingleton());
    }

    public function test_save_persists_the_settings_and_find_singleton_returns_them(): void
    {
        $instanceSettings = new InstanceSettings()
            ->setCommunityName('Night Racers')
            ->setSmtpEncryption(SmtpEncryption::Tls);

        $this->instanceSettingsRepository->save($instanceSettings);
        $this->entityManager->clear();

        $reloaded = $this->instanceSettingsRepository->findSingleton();
        self::assertInstanceOf(InstanceSettings::class, $reloaded);
        self::assertNotSame($instanceSettings, $reloaded);
        self::assertSame(InstanceSettings::SINGLETON_ID, $reloaded->getId());
        self::assertSame('Night Racers', $reloaded->getCommunityName());
        self::assertSame(SmtpEncryption::Tls, $reloaded->getSmtpEncryption());
    }

    public function test_insert_defaults_if_missing_creates_the_row_with_the_entity_defaults(): void
    {
        $this->instanceSettingsRepository->insertDefaultsIfMissing();

        $inserted = $this->instanceSettingsRepository->findSingleton();
        self::assertInstanceOf(InstanceSettings::class, $inserted);
        self::assertSame(InstanceSettings::SINGLETON_ID, $inserted->getId());
        self::assertSame(InstanceSettings::DEFAULT_COMMUNITY_NAME, $inserted->getCommunityName());
        self::assertSame('en', $inserted->getDefaultLocale());
        self::assertSame(date_default_timezone_get(), $inserted->getTimezone());
        self::assertFalse($inserted->isStatusPageEnabled());
        self::assertSame(SmtpEncryption::StartTls, $inserted->getSmtpEncryption());
        self::assertNull($inserted->getAddress());
        self::assertNull($inserted->getSmtpHost());
    }

    public function test_insert_defaults_if_missing_keeps_an_existing_row(): void
    {
        $this->instanceSettingsRepository->save(new InstanceSettings()->setCommunityName('Night Racers'));
        $this->entityManager->clear();

        $this->instanceSettingsRepository->insertDefaultsIfMissing();

        $kept = $this->instanceSettingsRepository->findSingleton();
        self::assertInstanceOf(InstanceSettings::class, $kept);
        self::assertSame('Night Racers', $kept->getCommunityName());
    }

    /**
     * @throws Exception
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->truncateInstanceSettings($this->entityManager);
        parent::tearDown();
    }
}
