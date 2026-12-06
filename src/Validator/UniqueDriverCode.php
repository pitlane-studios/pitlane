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

namespace App\Validator;

use Attribute;
use Override;
use Symfony\Component\Validator\Constraint;

/**
 * Class-level constraint checking that {@see $driverCodeField} is not another user's driver code.
 * Reads {@see $excludeIdField} off the same object so an account keeping its own code passes.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class UniqueDriverCode extends Constraint
{
    public string $driverCodeField = 'driverCode';

    public string $excludeIdField = 'userId';

    public string $message = 'This driver code is already taken.';

    #[Override]
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
