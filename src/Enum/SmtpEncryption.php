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

namespace App\Enum;

/**
 * How the mailer talks to the SMTP server configured in the instance settings.
 */
enum SmtpEncryption: string
{
    case StartTls = 'starttls';
    case Tls = 'tls';
    case None = 'none';
}
