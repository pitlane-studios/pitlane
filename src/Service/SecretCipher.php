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
use InvalidArgumentException;
use Override;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Authenticated encryption (libsodium secretbox) under a key derived from APP_SECRET with HKDF and its
 * own context label, so it never equals a key another APP_SECRET consumer derives. The stored value is
 * base64(nonce . ciphertext), so the same plaintext never encrypts twice to the same string.
 */
final readonly class SecretCipher implements SecretCipherInterface
{
    private const string KEY_CONTEXT = 'pitlane.secret-cipher';

    private string $key;

    /**
     * @throws InvalidArgumentException when APP_SECRET is empty: secrets must never be encrypted under a blank key
     */
    public function __construct(#[Autowire('%kernel.secret%'), SensitiveParameter] string $appSecret)
    {
        if ('' === $appSecret) {
            throw new InvalidArgumentException('APP_SECRET must be set to encrypt stored secrets.');
        }

        $this->key = hash_hkdf('sha256', $appSecret, \SODIUM_CRYPTO_SECRETBOX_KEYBYTES, self::KEY_CONTEXT);
    }

    #[Override]
    public function encrypt(#[SensitiveParameter] string $plaintext): string
    {
        $nonce = random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce.sodium_crypto_secretbox($plaintext, $nonce, $this->key));
    }

    /**
     * @throws UndecryptableSecretException
     */
    #[Override]
    public function decrypt(string $ciphertext): string
    {
        $decoded = base64_decode($ciphertext, true);
        if (false === $decoded || \strlen($decoded) < \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + \SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            throw new UndecryptableSecretException('The stored secret is not a valid encrypted value.');
        }

        $plaintext = sodium_crypto_secretbox_open(
            substr($decoded, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($decoded, 0, \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            $this->key,
        );
        if (false === $plaintext) {
            throw new UndecryptableSecretException('The stored secret cannot be decrypted; APP_SECRET may have changed since it was saved.');
        }

        return $plaintext;
    }
}
