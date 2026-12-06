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

namespace App\Entity;

use App\Enum\SmtpEncryption;
use App\Repository\InstanceSettingsRepository;
use App\Validator\EnabledLocale;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Installation-wide configuration, stored as a single row: every instance carries the fixed primary
 * key SINGLETON_ID, so a second instance can only ever collide with the first. Read it through
 * InstanceSettingsProviderInterface, which creates it with these defaults on first use.
 */
#[ORM\Entity(repositoryClass: InstanceSettingsRepository::class)]
#[ORM\Table(name: 'instance_settings')]
final class InstanceSettings
{
    public const int SINGLETON_ID = 1;

    public const string DEFAULT_COMMUNITY_NAME = 'Pitlane';

    #[ORM\Id]
    #[ORM\Column]
    private int $id = self::SINGLETON_ID;

    /** Title of the public status page, sender name of e-mails, header of invitation pages. */
    #[ORM\Column(length: 60)]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 60)]
    private string $communityName = self::DEFAULT_COMMUNITY_NAME;

    /** Interface language of visitors and of users who have not picked one. */
    #[ORM\Column(length: 10)]
    #[Assert\NotBlank]
    #[EnabledLocale]
    private string $defaultLocale = 'en';

    /** Public address (scheme + host, optional port) used in links sent by e-mail and on the status page. */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    #[Assert\Url(protocols: ['http', 'https'], requireTld: false)]
    #[Assert\Regex(pattern: '#^https?://[^/?\#]+$#i', message: 'Enter only a scheme and a host, without a path.')]
    private ?string $address = null;

    /** IANA time zone used to compute scheduled restarts. */
    #[ORM\Column(length: 64)]
    #[Assert\NotBlank]
    #[Assert\Timezone]
    private string $timezone;

    #[ORM\Column]
    private bool $statusPageEnabled = false;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $smtpHost = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1, max: 65535)]
    private ?int $smtpPort = null;

    #[ORM\Column(length: 10, enumType: SmtpEncryption::class)]
    private SmtpEncryption $smtpEncryption = SmtpEncryption::StartTls;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $smtpUsername = null;

    /** Encrypted with SecretCipherInterface; the plain password is only ever handed to the mailer. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $smtpPasswordEncrypted = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $smtpFromAddress = null;

    public function __construct()
    {
        $this->timezone = date_default_timezone_get();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCommunityName(): string
    {
        return $this->communityName;
    }

    public function setCommunityName(string $communityName): static
    {
        $this->communityName = $communityName;

        return $this;
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function setDefaultLocale(string $defaultLocale): static
    {
        $this->defaultLocale = $defaultLocale;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    public function setTimezone(string $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function isStatusPageEnabled(): bool
    {
        return $this->statusPageEnabled;
    }

    public function setStatusPageEnabled(bool $statusPageEnabled): static
    {
        $this->statusPageEnabled = $statusPageEnabled;

        return $this;
    }

    public function getSmtpHost(): ?string
    {
        return $this->smtpHost;
    }

    public function setSmtpHost(?string $smtpHost): static
    {
        $this->smtpHost = $smtpHost;

        return $this;
    }

    public function getSmtpPort(): ?int
    {
        return $this->smtpPort;
    }

    public function setSmtpPort(?int $smtpPort): static
    {
        $this->smtpPort = $smtpPort;

        return $this;
    }

    public function getSmtpEncryption(): SmtpEncryption
    {
        return $this->smtpEncryption;
    }

    public function setSmtpEncryption(SmtpEncryption $smtpEncryption): static
    {
        $this->smtpEncryption = $smtpEncryption;

        return $this;
    }

    public function getSmtpUsername(): ?string
    {
        return $this->smtpUsername;
    }

    public function setSmtpUsername(?string $smtpUsername): static
    {
        $this->smtpUsername = $smtpUsername;

        return $this;
    }

    public function getSmtpPasswordEncrypted(): ?string
    {
        return $this->smtpPasswordEncrypted;
    }

    public function setSmtpPasswordEncrypted(?string $smtpPasswordEncrypted): static
    {
        $this->smtpPasswordEncrypted = $smtpPasswordEncrypted;

        return $this;
    }

    public function getSmtpFromAddress(): ?string
    {
        return $this->smtpFromAddress;
    }

    public function setSmtpFromAddress(?string $smtpFromAddress): static
    {
        $this->smtpFromAddress = $smtpFromAddress;

        return $this;
    }

    /**
     * Derived, never stored, so it cannot drift from the fields: mail can go out once there is a
     * server to send through and an address to send from.
     */
    public function isSmtpConfigured(): bool
    {
        return null !== $this->smtpHost && '' !== trim($this->smtpHost)
            && null !== $this->smtpFromAddress && '' !== trim($this->smtpFromAddress);
    }
}
