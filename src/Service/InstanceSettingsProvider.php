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
use App\Repository\InstanceSettingsRepositoryInterface;
use Override;
use SensitiveParameter;

final readonly class InstanceSettingsProvider implements InstanceSettingsProviderInterface
{
    public function __construct(
        private InstanceSettingsRepositoryInterface $instanceSettingsRepository,
        private SecretCipherInterface $secretCipher,
    ) {
    }

    #[Override]
    public function get(): InstanceSettings
    {
        $instanceSettings = $this->instanceSettingsRepository->findSingleton();
        if ($instanceSettings instanceof InstanceSettings) {
            return $instanceSettings;
        }

        $this->instanceSettingsRepository->insertDefaultsIfMissing();
        $instanceSettings = $this->instanceSettingsRepository->findSingleton();
        \assert($instanceSettings instanceof InstanceSettings);

        return $instanceSettings;
    }

    #[Override]
    public function save(InstanceSettings $instanceSettings): void
    {
        $this->instanceSettingsRepository->save($instanceSettings);
    }

    #[Override]
    public function changeSmtpPassword(InstanceSettings $instanceSettings, #[SensitiveParameter] ?string $plainPassword): void
    {
        $instanceSettings->setSmtpPasswordEncrypted(
            null === $plainPassword ? null : $this->secretCipher->encrypt($plainPassword),
        );
    }

    /**
     * @throws UndecryptableSecretException
     */
    #[Override]
    public function revealSmtpPassword(InstanceSettings $instanceSettings): ?string
    {
        $smtpPasswordEncrypted = $instanceSettings->getSmtpPasswordEncrypted();

        return null === $smtpPasswordEncrypted ? null : $this->secretCipher->decrypt($smtpPasswordEncrypted);
    }
}
