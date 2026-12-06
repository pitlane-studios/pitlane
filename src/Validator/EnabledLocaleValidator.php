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

use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class EnabledLocaleValidator extends ConstraintValidator
{
    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private readonly array $enabledLocales,
    ) {
    }

    /**
     * @throws UnexpectedTypeException when applied through a constraint other than {@see EnabledLocale}
     */
    #[Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof EnabledLocale) {
            throw new UnexpectedTypeException($constraint, EnabledLocale::class);
        }

        // No locale means "follow the default"; whether one is required is NotBlank's job.
        if (null === $value) {
            return;
        }

        if (!\in_array($value, $this->enabledLocales, true)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
