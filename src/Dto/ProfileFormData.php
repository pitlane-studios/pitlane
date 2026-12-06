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

namespace App\Dto;

use App\DriverCode\DriverCodeGenerator;
use App\Entity\User;
use App\Validator\EnabledLocale;
use App\Validator\UniqueDriverCode;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * What a user changes about themselves on /account without re-entering their password: how they
 * are shown (name, driver code) and the language of their interface.
 */
#[UniqueDriverCode]
final class ProfileFormData
{
    public ?int $userId = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: User::NAME_MAX_LENGTH)]
    public string $name = '';

    #[Assert\NotBlank]
    #[Assert\Regex(pattern: DriverCodeGenerator::PATTERN, message: 'Use three letters, A to Z.')]
    public string $driverCode = '';

    /** Null follows the instance default language. */
    #[EnabledLocale]
    public ?string $locale = null;

    public static function fromUser(User $user): self
    {
        $profileFormData = new self();
        $profileFormData->userId = $user->getId();
        $profileFormData->name = $user->getName();
        $profileFormData->driverCode = $user->getDriverCode();
        $profileFormData->locale = $user->getLocale();

        return $profileFormData;
    }

    public function applyTo(User $user): void
    {
        $user
            ->setName(trim($this->name))
            ->setDriverCode($this->driverCode)
            ->setLocale($this->locale);
    }
}
