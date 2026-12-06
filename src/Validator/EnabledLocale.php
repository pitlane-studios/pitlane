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
use Symfony\Component\Validator\Constraint;

/**
 * The value must be one of the interface languages the application ships (framework.enabled_locales).
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class EnabledLocale extends Constraint
{
    public string $message = 'Choose one of the available languages.';
}
