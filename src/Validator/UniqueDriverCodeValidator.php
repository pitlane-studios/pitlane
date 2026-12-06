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

use App\Repository\UserRepositoryInterface;
use Override;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class UniqueDriverCodeValidator extends ConstraintValidator
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly PropertyAccessorInterface $propertyAccessor,
    ) {
    }

    /**
     * @throws UnexpectedTypeException  when applied through a constraint other than {@see UniqueDriverCode}
     * @throws UnexpectedValueException when the validated value is not an object
     */
    #[Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueDriverCode) {
            throw new UnexpectedTypeException($constraint, UniqueDriverCode::class);
        }

        if (!\is_object($value)) {
            throw new UnexpectedValueException($value, 'object');
        }

        $driverCode = $this->propertyAccessor->getValue($value, $constraint->driverCodeField);

        // A blank code is derived on save, so there is nothing to collide with yet.
        if (!\is_string($driverCode) || '' === $driverCode) {
            return;
        }

        $existingUser = $this->userRepository->findOneBy(['driverCode' => $driverCode]);

        if (null === $existingUser || $existingUser->getId() === $this->propertyAccessor->getValue($value, $constraint->excludeIdField)) {
            return;
        }

        $this->context->buildViolation($constraint->message)
            ->atPath($constraint->driverCodeField)
            ->addViolation();
    }
}
