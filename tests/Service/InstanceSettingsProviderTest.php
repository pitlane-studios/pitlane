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

namespace App\Tests\Service;

use App\Entity\InstanceSettings;
use App\Entity\User;
use App\Enum\SmtpEncryption;
use App\Enum\UserRole;
use App\Exception\UndecryptableSecretException;
use App\Repository\InstanceSettingsRepositoryInterface;
use App\Service\InstanceSettingsProvider;
use App\Service\InstanceSettingsProviderInterface;
use App\Service\SecretCipherInterface;
use App\Tests\Support\ResetsDatabase;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class InstanceSettingsProviderTest extends KernelTestCase
{
    use ResetsDatabase;

    private EntityManagerInterface $entityManager;

    private InstanceSettingsProviderInterface $instanceSettingsProvider;

    /**
     * @throws Exception
     */
    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->instanceSettingsProvider = self::getContainer()->get(InstanceSettingsProviderInterface::class);

        $this->truncateInstanceSettings($this->entityManager);
    }

    /**
     * @throws Exception
     */
    public function test_get_creates_and_persists_the_defaults_on_an_empty_database(): void
    {
        $instanceSettings = $this->instanceSettingsProvider->get();

        self::assertSame(1, $this->countRows());
        $this->entityManager->clear();
        $reloaded = $this->entityManager->find(InstanceSettings::class, InstanceSettings::SINGLETON_ID);
        self::assertInstanceOf(InstanceSettings::class, $reloaded);
        self::assertSame($instanceSettings->getId(), $reloaded->getId());
        self::assertSame('Pitlane', $reloaded->getCommunityName());
        self::assertSame('en', $reloaded->getDefaultLocale());
        self::assertFalse($reloaded->isStatusPageEnabled());
        self::assertSame(SmtpEncryption::StartTls, $reloaded->getSmtpEncryption());
    }

    /**
     * @throws Exception
     */
    public function test_get_on_an_empty_database_flushes_nothing_else_pending(): void
    {
        $this->entityManager->persist(new User('pending@pitlane.test', UserRole::Operator));

        $this->instanceSettingsProvider->get();

        self::assertSame(1, $this->countRows());
        self::assertSame(0, $this->entityManager->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM users WHERE email = :email',
            ['email' => 'pending@pitlane.test'],
        ));
        $this->entityManager->clear();
    }

    public function test_get_inserts_nothing_when_the_row_already_exists(): void
    {
        $existing = new InstanceSettings();
        $instanceSettingsRepository = $this->createMock(InstanceSettingsRepositoryInterface::class);
        $instanceSettingsRepository->method('findSingleton')->willReturn($existing);
        $instanceSettingsRepository->expects(self::never())->method('insertDefaultsIfMissing');

        $instanceSettingsProvider = new InstanceSettingsProvider($instanceSettingsRepository, self::createStub(SecretCipherInterface::class));

        self::assertSame($existing, $instanceSettingsProvider->get());
    }

    /**
     * @throws Exception
     */
    public function test_get_returns_the_same_row_the_second_time(): void
    {
        $first = $this->instanceSettingsProvider->get();
        $first->setCommunityName('Night Racers');

        $this->instanceSettingsProvider->save($first);
        $this->entityManager->clear();

        $second = $this->instanceSettingsProvider->get();

        self::assertSame('Night Racers', $second->getCommunityName());
        self::assertSame(1, $this->countRows());
    }

    public function test_save_persists_changes(): void
    {
        $instanceSettings = $this->instanceSettingsProvider->get();
        $instanceSettings->setStatusPageEnabled(true)->setSmtpHost('smtp.example.org');

        $this->instanceSettingsProvider->save($instanceSettings);
        $this->entityManager->clear();

        $reloaded = $this->instanceSettingsProvider->get();
        self::assertTrue($reloaded->isStatusPageEnabled());
        self::assertSame('smtp.example.org', $reloaded->getSmtpHost());
    }

    /**
     * @throws Exception
     */
    public function test_the_smtp_password_is_never_stored_in_plain_text(): void
    {
        $instanceSettings = $this->instanceSettingsProvider->get();

        $this->instanceSettingsProvider->changeSmtpPassword($instanceSettings, 'plain-smtp-secret');
        $this->instanceSettingsProvider->save($instanceSettings);

        $rawValue = $this->entityManager->getConnection()->fetchOne('SELECT smtp_password_encrypted FROM instance_settings');
        self::assertIsString($rawValue);
        self::assertNotSame('', $rawValue);
        self::assertNotSame('plain-smtp-secret', $rawValue);
        self::assertStringNotContainsString('plain-smtp-secret', $rawValue);
        self::assertSame($rawValue, $instanceSettings->getSmtpPasswordEncrypted());
    }

    /**
     * @throws UndecryptableSecretException
     */
    public function test_reveal_round_trips_the_password_through_the_database(): void
    {
        $instanceSettings = $this->instanceSettingsProvider->get();
        $this->instanceSettingsProvider->changeSmtpPassword($instanceSettings, 'plain-smtp-secret');
        $this->instanceSettingsProvider->save($instanceSettings);

        $this->entityManager->clear();

        $reloaded = $this->instanceSettingsProvider->get();

        self::assertSame('plain-smtp-secret', $this->instanceSettingsProvider->revealSmtpPassword($reloaded));
    }

    public function test_change_password_with_null_clears_it(): void
    {
        $instanceSettings = $this->instanceSettingsProvider->get();
        $this->instanceSettingsProvider->changeSmtpPassword($instanceSettings, 'plain-smtp-secret');

        $this->instanceSettingsProvider->changeSmtpPassword($instanceSettings, null);

        self::assertNull($instanceSettings->getSmtpPasswordEncrypted());
    }

    /**
     * @throws UndecryptableSecretException
     */
    public function test_reveal_returns_null_when_no_password_is_set(): void
    {
        $instanceSettings = $this->instanceSettingsProvider->get();

        self::assertNull($this->instanceSettingsProvider->revealSmtpPassword($instanceSettings));
    }

    /**
     * @throws UndecryptableSecretException
     */
    public function test_reveal_fails_on_a_corrupt_stored_value(): void
    {
        $instanceSettings = $this->instanceSettingsProvider->get();
        $instanceSettings->setSmtpPasswordEncrypted('corrupt');

        $this->expectException(UndecryptableSecretException::class);

        $this->instanceSettingsProvider->revealSmtpPassword($instanceSettings);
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

    /**
     * @throws Exception
     */
    private function countRows(): int
    {
        $count = $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM instance_settings');
        self::assertIsInt($count);

        return $count;
    }
}
