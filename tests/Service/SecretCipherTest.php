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

use App\Exception\UndecryptableSecretException;
use App\Service\SecretCipher;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SecretCipherTest extends TestCase
{
    private const string SECRET = 'test-app-secret';

    public function test_decrypt_round_trips_the_plaintext(): void
    {
        $secretCipher = new SecretCipher(self::SECRET);

        self::assertSame('s3cr3t pass', $secretCipher->decrypt($secretCipher->encrypt('s3cr3t pass')));
    }

    public function test_an_empty_plaintext_round_trips(): void
    {
        $secretCipher = new SecretCipher(self::SECRET);

        self::assertSame('', $secretCipher->decrypt($secretCipher->encrypt('')));
    }

    public function test_encrypted_value_hides_the_plaintext(): void
    {
        $encrypted = new SecretCipher(self::SECRET)->encrypt('s3cr3t-pass');

        self::assertNotSame('s3cr3t-pass', $encrypted);
        self::assertStringNotContainsString('s3cr3t-pass', $encrypted);
        self::assertStringNotContainsString('s3cr3t-pass', (string) base64_decode($encrypted, true));
    }

    public function test_the_same_plaintext_encrypts_differently_each_time(): void
    {
        $secretCipher = new SecretCipher(self::SECRET);

        self::assertNotSame($secretCipher->encrypt('s3cr3t'), $secretCipher->encrypt('s3cr3t'));
    }

    public function test_encrypted_value_is_nonce_plus_ciphertext_in_base64(): void
    {
        $encrypted = new SecretCipher(self::SECRET)->encrypt('abc');

        $decoded = base64_decode($encrypted, true);
        self::assertIsString($decoded);
        self::assertSame(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + \SODIUM_CRYPTO_SECRETBOX_MACBYTES + 3, \strlen($decoded));
    }

    public function test_an_empty_secret_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('APP_SECRET must be set to encrypt stored secrets.');

        new SecretCipher('');
    }

    /**
     * @throws UndecryptableSecretException
     */
    public function test_decrypt_rejects_data_encrypted_under_another_secret(): void
    {
        $encrypted = new SecretCipher('another-secret')->encrypt('s3cr3t');

        $this->expectException(UndecryptableSecretException::class);
        $this->expectExceptionMessageIsOrContains('The stored secret cannot be decrypted; APP_SECRET may have changed since it was saved.');

        new SecretCipher(self::SECRET)->decrypt($encrypted);
    }

    /**
     * @throws UndecryptableSecretException
     */
    public function test_decrypt_rejects_tampered_data(): void
    {
        $secretCipher = new SecretCipher(self::SECRET);
        $decoded = (string) base64_decode($secretCipher->encrypt('s3cr3t'), true);
        // Flip the lowest bit of the last byte: the MAC no longer matches.
        $decoded = substr($decoded, 0, -1).(substr($decoded, -1) ^ "\x01");

        $this->expectException(UndecryptableSecretException::class);
        $this->expectExceptionMessageIsOrContains('The stored secret cannot be decrypted; APP_SECRET may have changed since it was saved.');

        $secretCipher->decrypt(base64_encode($decoded));
    }

    /**
     * @throws UndecryptableSecretException
     */
    #[DataProvider('malformed_ciphertexts')]
    public function test_decrypt_rejects_malformed_values(string $ciphertext): void
    {
        $secretCipher = new SecretCipher(self::SECRET);

        $this->expectException(UndecryptableSecretException::class);
        $this->expectExceptionMessageIsOrContains('The stored secret is not a valid encrypted value.');

        $secretCipher->decrypt($ciphertext);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformed_ciphertexts(): iterable
    {
        yield 'not base64' => ['%%% not base64 %%%'];
        yield 'empty' => [''];
        yield 'too short' => [base64_encode('short')];
        yield 'one byte short of nonce and mac' => [base64_encode(str_repeat('a', \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + \SODIUM_CRYPTO_SECRETBOX_MACBYTES - 1))];
    }

    /**
     * @throws UndecryptableSecretException
     */
    public function test_decrypt_accepts_the_minimum_length_for_an_empty_plaintext(): void
    {
        // Exactly nonce + MAC bytes is a valid envelope (empty plaintext), so the length guard must not reject it.
        $secretCipher = new SecretCipher(self::SECRET);

        self::assertSame('', $secretCipher->decrypt($secretCipher->encrypt('')));
    }
}
