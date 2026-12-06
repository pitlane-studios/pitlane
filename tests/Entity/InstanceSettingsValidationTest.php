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

namespace App\Tests\Entity;

use App\Entity\InstanceSettings;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class InstanceSettingsValidationTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $this->validator = self::getContainer()->get(ValidatorInterface::class);
    }

    public function test_default_settings_have_no_violations(): void
    {
        self::assertCount(0, $this->validator->validate(new InstanceSettings()));
    }

    public function test_fully_filled_settings_have_no_violations(): void
    {
        $instanceSettings = new InstanceSettings()
            ->setCommunityName(str_repeat('a', 60))
            ->setAddress('https://race.example.org')
            ->setTimezone('Europe/Paris')
            ->setSmtpHost('smtp.example.org')
            ->setSmtpPort(587)
            ->setSmtpUsername('mailer')
            ->setSmtpFromAddress('race@example.org');

        self::assertCount(0, $this->validator->validate($instanceSettings));
    }

    #[DataProvider('valid_addresses')]
    public function test_valid_address_is_accepted(string $address): void
    {
        $instanceSettings = new InstanceSettings()->setAddress($address);

        self::assertCount(0, $this->validator->validate($instanceSettings));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function valid_addresses(): iterable
    {
        yield 'https host' => ['https://race.example.org'];
        yield 'http ip' => ['http://203.0.113.7'];
        yield 'http host with port' => ['http://host:8080'];
    }

    #[DataProvider('invalid_settings')]
    public function test_invalid_settings_are_rejected(InstanceSettings $instanceSettings, string $expectedPropertyPath): void
    {
        $constraintViolationList = $this->validator->validate($instanceSettings);

        $propertyPaths = [];
        foreach ($constraintViolationList as $violation) {
            $propertyPaths[] = $violation->getPropertyPath();
        }

        self::assertContains($expectedPropertyPath, $propertyPaths);
    }

    /**
     * @return iterable<string, array{InstanceSettings, string}>
     */
    public static function invalid_settings(): iterable
    {
        yield 'empty community name' => [new InstanceSettings()->setCommunityName(''), 'communityName'];
        yield 'whitespace community name' => [new InstanceSettings()->setCommunityName('   '), 'communityName'];
        yield 'community name too long' => [new InstanceSettings()->setCommunityName(str_repeat('a', 61)), 'communityName'];
        yield 'empty locale' => [new InstanceSettings()->setDefaultLocale(''), 'defaultLocale'];
        yield 'disabled locale' => [new InstanceSettings()->setDefaultLocale('fr'), 'defaultLocale'];
        yield 'empty timezone' => [new InstanceSettings()->setTimezone(''), 'timezone'];
        yield 'invalid timezone' => [new InstanceSettings()->setTimezone('Mars/Olympus'), 'timezone'];
        yield 'address with path' => [new InstanceSettings()->setAddress('https://race.example.org/pitlane'), 'address'];
        yield 'address with trailing slash' => [new InstanceSettings()->setAddress('https://race.example.org/'), 'address'];
        yield 'address with query' => [new InstanceSettings()->setAddress('https://race.example.org?a=b'), 'address'];
        yield 'address with fragment' => [new InstanceSettings()->setAddress('https://race.example.org#top'), 'address'];
        yield 'address with ftp scheme' => [new InstanceSettings()->setAddress('ftp://race.example.org'), 'address'];
        yield 'address without scheme' => [new InstanceSettings()->setAddress('race.example.org'), 'address'];
        yield 'address too long' => [new InstanceSettings()->setAddress('https://'.str_repeat('a', 248)), 'address'];
        yield 'smtp host too long' => [new InstanceSettings()->setSmtpHost(str_repeat('a', 256)), 'smtpHost'];
        yield 'smtp port zero' => [new InstanceSettings()->setSmtpPort(0), 'smtpPort'];
        yield 'smtp port too high' => [new InstanceSettings()->setSmtpPort(65536), 'smtpPort'];
        yield 'smtp username too long' => [new InstanceSettings()->setSmtpUsername(str_repeat('a', 256)), 'smtpUsername'];
        yield 'invalid from address' => [new InstanceSettings()->setSmtpFromAddress('not-an-email'), 'smtpFromAddress'];
        yield 'from address too long' => [new InstanceSettings()->setSmtpFromAddress(str_repeat('a', 60).'@'.str_repeat('b', 60).'.'.str_repeat('c', 60).'.org'), 'smtpFromAddress'];
    }

    #[DataProvider('boundary_settings')]
    public function test_boundary_values_are_accepted(InstanceSettings $instanceSettings): void
    {
        self::assertCount(0, $this->validator->validate($instanceSettings));
    }

    /**
     * @return iterable<string, array{InstanceSettings}>
     */
    public static function boundary_settings(): iterable
    {
        yield 'smtp port 1' => [new InstanceSettings()->setSmtpPort(1)];
        yield 'smtp port 65535' => [new InstanceSettings()->setSmtpPort(65535)];
        yield 'community name 60 chars' => [new InstanceSettings()->setCommunityName(str_repeat('a', 60))];
        yield 'smtp host 255 chars' => [new InstanceSettings()->setSmtpHost(str_repeat('a', 255))];
        yield 'smtp username 255 chars' => [new InstanceSettings()->setSmtpUsername(str_repeat('a', 255))];
    }
}
