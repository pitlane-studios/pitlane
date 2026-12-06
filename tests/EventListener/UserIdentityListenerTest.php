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

namespace App\Tests\EventListener;

use App\Entity\Server;
use App\Entity\User;
use App\Enum\DurationUnit;
use App\Enum\SessionType;
use App\Enum\UserRole;
use App\Tests\Support\ResetsDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UserIdentityListenerTest extends KernelTestCase
{
    use ResetsDatabase;

    private EntityManagerInterface $entityManager;

    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->truncateUsers($this->entityManager);
    }

    public function test_a_blank_name_falls_back_to_the_email_local_part(): void
    {
        $user = $this->persist('jane.doe@pitlane.test');

        self::assertSame('jane.doe', $user->getName());
    }

    public function test_a_whitespace_only_name_falls_back_to_the_email_local_part(): void
    {
        $user = $this->persist('jane.doe@pitlane.test', name: "  \t ");

        self::assertSame('jane.doe', $user->getName());
    }

    public function test_a_long_local_part_is_truncated_to_the_name_limit(): void
    {
        $user = $this->persist(\sprintf('%s@pitlane.test', str_repeat('abcdefghij', 6)));

        self::assertSame(str_repeat('abcdefghij', 5), $user->getName());
    }

    public function test_a_local_part_of_exactly_the_name_limit_is_kept_whole(): void
    {
        $localPart = str_repeat('abcdefghij', 5);

        $user = $this->persist(\sprintf('%s@pitlane.test', $localPart));

        self::assertSame($localPart, $user->getName());
    }

    public function test_an_explicit_name_is_kept(): void
    {
        $user = $this->persist('jane.doe@pitlane.test', name: 'Jane Doe');

        self::assertSame('Jane Doe', $user->getName());
    }

    public function test_a_blank_driver_code_is_derived_from_the_name(): void
    {
        $user = $this->persist('someone@pitlane.test', name: 'Max Verstappen');

        self::assertSame('MAX', $user->getDriverCode());
    }

    public function test_a_blank_driver_code_is_derived_from_the_email_when_the_name_is_blank(): void
    {
        $user = $this->persist('lewis@pitlane.test');

        self::assertSame('LEW', $user->getDriverCode());
    }

    public function test_an_explicit_driver_code_is_kept(): void
    {
        $user = $this->persist('someone@pitlane.test', name: 'Max Verstappen', driverCode: 'ZZZ');

        self::assertSame('ZZZ', $user->getDriverCode());
    }

    public function test_a_derived_code_skips_a_code_already_stored(): void
    {
        $this->persist('first@pitlane.test', name: 'Max Verstappen');
        $this->entityManager->clear();

        $second = $this->persist('second@pitlane.test', name: 'Max Verstappen');

        self::assertSame('MAV', $second->getDriverCode());
    }

    public function test_users_flushed_together_get_distinct_derived_codes(): void
    {
        $first = $this->persist('first@pitlane.test', name: 'Max Verstappen', flush: false);
        $second = $this->persist('second@pitlane.test', name: 'Max Verstappen', flush: false);
        $third = $this->persist('third@pitlane.test', name: 'Max Verstappen', flush: false);

        $this->entityManager->flush();

        self::assertSame('MAX', $first->getDriverCode());
        self::assertSame('MAV', $second->getDriverCode());
        self::assertSame('MAE', $third->getDriverCode());
    }

    public function test_a_derived_code_skips_an_explicit_code_scheduled_in_the_same_flush(): void
    {
        $this->persist('first@pitlane.test', name: 'Someone', driverCode: 'MAX', flush: false);
        $second = $this->persist('second@pitlane.test', name: 'Max Verstappen', flush: false);

        $this->entityManager->flush();

        self::assertSame('MAV', $second->getDriverCode());
    }

    public function test_other_scheduled_entities_are_ignored_when_deriving_a_code(): void
    {
        $this->entityManager->persist($this->makeServer());
        $user = $this->persist('someone@pitlane.test', name: 'Max Verstappen', flush: false);

        $this->entityManager->flush();

        self::assertSame('MAX', $user->getDriverCode());
    }

    public function test_the_stored_values_survive_a_reload(): void
    {
        $user = $this->persist('jane.doe@pitlane.test');
        $id = $user->getId();
        $this->entityManager->clear();

        $reloaded = $this->entityManager->getRepository(User::class)->find($id);

        self::assertInstanceOf(User::class, $reloaded);
        self::assertSame('jane.doe', $reloaded->getName());
        self::assertSame('JAN', $reloaded->getDriverCode());
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->truncateUsers($this->entityManager);
        $this->truncateServers($this->entityManager);
        parent::tearDown();
    }

    private function persist(string $email, string $name = '', string $driverCode = '', bool $flush = true): User
    {
        $user = new User($email, UserRole::Operator)
            ->setName($name)
            ->setDriverCode($driverCode)
            ->setPassword('hashed-password');

        $this->entityManager->persist($user);
        if ($flush) {
            $this->entityManager->flush();
        }

        return $user;
    }

    private function makeServer(): Server
    {
        return new Server(
            name: 'Spa Endurance',
            serverName: 'Pitlane - Spa Endurance',
            track: 'spa',
            trackLayout: null,
            cars: ['ks_ferrari_488_gt3'],
            password: '',
            adminPassword: 'admin-secret',
            maxClients: 20,
            tcpPort: 9600,
            udpPort: 9601,
            httpPort: 8081,
            sessionType: SessionType::Race,
            sessionDuration: 60,
            durationUnit: DurationUnit::Minutes,
            weatherGraphics: '3_clear',
            ambientTemp: 22,
            trackTemp: 28,
            dynamicTrack: true,
            trackGrip: 96,
            tcpNoDelay: true,
            registerToLobby: true,
        );
    }
}
