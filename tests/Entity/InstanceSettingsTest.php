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
use App\Enum\SmtpEncryption;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InstanceSettingsTest extends TestCase
{
    public function test_new_settings_expose_the_defaults(): void
    {
        $instanceSettings = new InstanceSettings();

        self::assertSame(1, $instanceSettings->getId());
        self::assertSame('Pitlane', $instanceSettings->getCommunityName());
        self::assertSame('en', $instanceSettings->getDefaultLocale());
        self::assertNull($instanceSettings->getAddress());
        self::assertSame(date_default_timezone_get(), $instanceSettings->getTimezone());
        self::assertFalse($instanceSettings->isStatusPageEnabled());
        self::assertNull($instanceSettings->getSmtpHost());
        self::assertNull($instanceSettings->getSmtpPort());
        self::assertSame(SmtpEncryption::StartTls, $instanceSettings->getSmtpEncryption());
        self::assertNull($instanceSettings->getSmtpUsername());
        self::assertNull($instanceSettings->getSmtpPasswordEncrypted());
        self::assertNull($instanceSettings->getSmtpFromAddress());
        self::assertFalse($instanceSettings->isSmtpConfigured());
    }

    public function test_setters_are_fluent_and_store_values(): void
    {
        $instanceSettings = new InstanceSettings();

        $result = $instanceSettings
            ->setCommunityName('Night Racers')
            ->setDefaultLocale('fr')
            ->setAddress('https://race.example.org')
            ->setTimezone('Europe/Paris')
            ->setStatusPageEnabled(true)
            ->setSmtpHost('smtp.example.org')
            ->setSmtpPort(587)
            ->setSmtpEncryption(SmtpEncryption::Tls)
            ->setSmtpUsername('mailer')
            ->setSmtpPasswordEncrypted('encrypted')
            ->setSmtpFromAddress('race@example.org');

        self::assertSame($instanceSettings, $result);
        self::assertSame('Night Racers', $instanceSettings->getCommunityName());
        self::assertSame('fr', $instanceSettings->getDefaultLocale());
        self::assertSame('https://race.example.org', $instanceSettings->getAddress());
        self::assertSame('Europe/Paris', $instanceSettings->getTimezone());
        self::assertTrue($instanceSettings->isStatusPageEnabled());
        self::assertSame('smtp.example.org', $instanceSettings->getSmtpHost());
        self::assertSame(587, $instanceSettings->getSmtpPort());
        self::assertSame(SmtpEncryption::Tls, $instanceSettings->getSmtpEncryption());
        self::assertSame('mailer', $instanceSettings->getSmtpUsername());
        self::assertSame('encrypted', $instanceSettings->getSmtpPasswordEncrypted());
        self::assertSame('race@example.org', $instanceSettings->getSmtpFromAddress());
    }

    public function test_nullable_fields_can_be_cleared(): void
    {
        $instanceSettings = new InstanceSettings()
            ->setAddress('https://race.example.org')
            ->setSmtpHost('smtp.example.org')
            ->setSmtpPort(25)
            ->setSmtpUsername('mailer')
            ->setSmtpPasswordEncrypted('encrypted')
            ->setSmtpFromAddress('race@example.org');

        $instanceSettings
            ->setAddress(null)
            ->setSmtpHost(null)
            ->setSmtpPort(null)
            ->setSmtpUsername(null)
            ->setSmtpPasswordEncrypted(null)
            ->setSmtpFromAddress(null);

        self::assertNull($instanceSettings->getAddress());
        self::assertNull($instanceSettings->getSmtpHost());
        self::assertNull($instanceSettings->getSmtpPort());
        self::assertNull($instanceSettings->getSmtpUsername());
        self::assertNull($instanceSettings->getSmtpPasswordEncrypted());
        self::assertNull($instanceSettings->getSmtpFromAddress());
    }

    #[DataProvider('smtp_configured_cases')]
    public function test_is_smtp_configured(?string $host, ?string $fromAddress, bool $expected): void
    {
        $instanceSettings = new InstanceSettings()
            ->setSmtpHost($host)
            ->setSmtpFromAddress($fromAddress);

        self::assertSame($expected, $instanceSettings->isSmtpConfigured());
    }

    /**
     * @return iterable<string, array{?string, ?string, bool}>
     */
    public static function smtp_configured_cases(): iterable
    {
        yield 'host and from address' => ['smtp.example.org', 'race@example.org', true];
        yield 'no host' => [null, 'race@example.org', false];
        yield 'no from address' => ['smtp.example.org', null, false];
        yield 'neither' => [null, null, false];
        yield 'empty host' => ['', 'race@example.org', false];
        yield 'empty from address' => ['smtp.example.org', '', false];
        yield 'whitespace host' => ['   ', 'race@example.org', false];
        yield 'whitespace from address' => ['smtp.example.org', "  \t", false];
        yield 'padded values' => [' smtp.example.org ', ' race@example.org ', true];
    }
}
