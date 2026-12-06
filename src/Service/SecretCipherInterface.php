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

use App\Exception\UndecryptableSecretException;
use SensitiveParameter;

/**
 * Encrypts secrets stored at rest (the SMTP password) with a key derived from APP_SECRET.
 */
interface SecretCipherInterface
{
    public function encrypt(#[SensitiveParameter] string $plaintext): string;

    /**
     * @throws UndecryptableSecretException when the value is corrupt or was encrypted under another APP_SECRET
     */
    public function decrypt(string $ciphertext): string;
}
