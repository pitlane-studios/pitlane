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

namespace App\Tests\Validator;

use App\Dto\ProfileFormData;
use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\UserRepositoryInterface;
use App\Validator\UniqueDriverCode;
use App\Validator\UniqueDriverCodeValidator;
use Override;
use ReflectionProperty;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<UniqueDriverCodeValidator>
 */
final class UniqueDriverCodeValidatorTest extends ConstraintValidatorTestCase
{
    /**
     * The code the stubbed repository reports as already taken; null means every code is free.
     */
    private ?string $existingCode = null;

    /**
     * The id carried by the user the stubbed repository returns for {@see $existingCode}.
     */
    private int $existingUserId = 5;

    public function test_no_matching_user_raises_no_violation(): void
    {
        $this->validator->validate($this->formData('MAX', userId: null), new UniqueDriverCode());

        $this->assertNoViolation();
    }

    public function test_a_blank_code_raises_no_violation_without_querying_the_repository(): void
    {
        $userRepository = $this->createMock(UserRepositoryInterface::class);
        $userRepository->expects(self::never())->method('findOneBy');

        $uniqueDriverCodeValidator = new UniqueDriverCodeValidator($userRepository, PropertyAccess::createPropertyAccessor());
        $uniqueDriverCodeValidator->validateInContext($this->formData('', userId: null), new UniqueDriverCode(), $this->context);

        $this->assertNoViolation();
    }

    public function test_a_non_string_code_raises_no_violation_without_querying_the_repository(): void
    {
        $userRepository = $this->createMock(UserRepositoryInterface::class);
        $userRepository->expects(self::never())->method('findOneBy');

        $subject = new class {
            public ?string $driverCode = null;

            public ?int $userId = null;
        };

        $uniqueDriverCodeValidator = new UniqueDriverCodeValidator($userRepository, PropertyAccess::createPropertyAccessor());
        $uniqueDriverCodeValidator->validateInContext($subject, new UniqueDriverCode(), $this->context);

        $this->assertNoViolation();
    }

    public function test_a_match_belonging_to_the_excluded_id_raises_no_violation(): void
    {
        $this->existingCode = 'MAX';

        $this->validator->validate($this->formData('MAX', userId: $this->existingUserId), new UniqueDriverCode());

        $this->assertNoViolation();
    }

    public function test_a_match_belonging_to_another_id_is_rejected(): void
    {
        $this->existingCode = 'MAX';

        $this->validator->validate($this->formData('MAX', userId: 6), new UniqueDriverCode());

        $this->buildViolation('This driver code is already taken.')
            ->atPath('property.path.driverCode')
            ->assertRaised();
    }

    public function test_a_match_is_rejected_when_creating_a_new_user(): void
    {
        $this->existingCode = 'MAX';

        $this->validator->validate($this->formData('MAX', userId: null), new UniqueDriverCode());

        $this->buildViolation('This driver code is already taken.')
            ->atPath('property.path.driverCode')
            ->assertRaised();
    }

    public function test_the_constraint_fields_and_message_are_honoured(): void
    {
        $this->existingCode = 'MAX';

        $subject = new class {
            public string $code = 'MAX';

            public ?int $ownerId = 6;
        };

        $uniqueDriverCode = new UniqueDriverCode();
        $uniqueDriverCode->driverCodeField = 'code';
        $uniqueDriverCode->excludeIdField = 'ownerId';
        $uniqueDriverCode->message = 'custom';

        $this->validator->validate($subject, $uniqueDriverCode);

        $this->buildViolation('custom')
            ->atPath('property.path.code')
            ->assertRaised();
    }

    public function test_the_constraint_defaults_and_target(): void
    {
        $uniqueDriverCode = new UniqueDriverCode();

        self::assertSame('driverCode', $uniqueDriverCode->driverCodeField);
        self::assertSame('userId', $uniqueDriverCode->excludeIdField);
        self::assertSame('This driver code is already taken.', $uniqueDriverCode->message);
        self::assertSame(UniqueDriverCode::CLASS_CONSTRAINT, $uniqueDriverCode->getTargets());
    }

    public function test_it_rejects_a_foreign_constraint(): void
    {
        $this->expectException(UnexpectedTypeException::class);

        $this->validator->validate($this->formData('MAX', userId: null), new NotBlank());
    }

    public function test_it_rejects_a_non_object_value(): void
    {
        $this->expectException(UnexpectedValueException::class);

        $this->validator->validate('not-an-object', new UniqueDriverCode());
    }

    #[Override]
    protected function createValidator(): ConstraintValidatorInterface
    {
        $userRepository = self::createStub(UserRepositoryInterface::class);
        $userRepository->method('findOneBy')->willReturnCallback($this->findOneByDriverCode(...));

        return new UniqueDriverCodeValidator($userRepository, PropertyAccess::createPropertyAccessor());
    }

    private function formData(string $driverCode, ?int $userId): ProfileFormData
    {
        $profileFormData = new ProfileFormData();
        $profileFormData->driverCode = $driverCode;
        $profileFormData->userId = $userId;

        return $profileFormData;
    }

    private function userWithId(int $id): User
    {
        $user = new User('existing@pitlane.test', UserRole::Operator);
        new ReflectionProperty(User::class, 'id')->setValue($user, $id);

        return $user;
    }

    /**
     * @param array<string, mixed> $criteria
     */
    private function findOneByDriverCode(array $criteria): ?User
    {
        return $criteria['driverCode'] === $this->existingCode ? $this->userWithId($this->existingUserId) : null;
    }
}
