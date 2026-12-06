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

namespace App\Tests\Enum;

use App\Enum\SmtpEncryption;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SmtpEncryptionTest extends TestCase
{
    #[DataProvider('backed_values')]
    public function test_backed_value(SmtpEncryption $smtpEncryption, string $expected): void
    {
        self::assertSame($expected, $smtpEncryption->value);
        self::assertSame($smtpEncryption, SmtpEncryption::from($expected));
    }

    /**
     * @return iterable<string, array{SmtpEncryption, string}>
     */
    public static function backed_values(): iterable
    {
        yield 'starttls' => [SmtpEncryption::StartTls, 'starttls'];
        yield 'tls' => [SmtpEncryption::Tls, 'tls'];
        yield 'none' => [SmtpEncryption::None, 'none'];
    }
}
