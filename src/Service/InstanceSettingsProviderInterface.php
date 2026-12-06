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

namespace App\Service;

use App\Entity\InstanceSettings;
use App\Exception\UndecryptableSecretException;
use SensitiveParameter;

/**
 * Single entry point to the installation-wide settings.
 */
interface InstanceSettingsProviderInterface
{
    /**
     * The settings, created with their defaults on first read (without flushing anything else pending).
     */
    public function get(): InstanceSettings;

    public function save(InstanceSettings $instanceSettings): void;

    /**
     * Stores the SMTP password encrypted; null clears it. Does not flush: call save() afterwards.
     */
    public function changeSmtpPassword(InstanceSettings $instanceSettings, #[SensitiveParameter] ?string $plainPassword): void;

    /**
     * The decrypted SMTP password, for the mailer transport only — never pass it to a template.
     *
     * @throws UndecryptableSecretException when APP_SECRET changed since the password was saved
     */
    public function revealSmtpPassword(InstanceSettings $instanceSettings): ?string;
}
