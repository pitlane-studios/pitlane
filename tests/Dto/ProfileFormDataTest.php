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

namespace App\Tests\Dto;

use App\Dto\ProfileFormData;
use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\UserRepositoryInterface;
use App\Validator\EnabledLocaleValidator;
use App\Validator\UniqueDriverCodeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\Validation;

final class ProfileFormDataTest extends TestCase
{
    public function test_it_exposes_deterministic_defaults(): void
    {
        $profileFormData = new ProfileFormData();

        self::assertNull($profileFormData->userId);
        self::assertSame('', $profileFormData->name);
        self::assertSame('', $profileFormData->driverCode);
        self::assertNull($profileFormData->locale);
    }

    public function test_from_user_maps_every_field(): void
    {
        $user = new User('operator@pitlane.test', UserRole::Operator)
            ->setName('Max Verstappen')
            ->setDriverCode('MAX')
            ->setLocale('en');
        new ReflectionProperty(User::class, 'id')->setValue($user, 9);

        $profileFormData = ProfileFormData::fromUser($user);

        self::assertSame(9, $profileFormData->userId);
        self::assertSame('Max Verstappen', $profileFormData->name);
        self::assertSame('MAX', $profileFormData->driverCode);
        self::assertSame('en', $profileFormData->locale);
    }

    public function test_from_user_keeps_a_null_locale(): void
    {
        $profileFormData = ProfileFormData::fromUser(new User('operator@pitlane.test', UserRole::Operator));

        self::assertNull($profileFormData->locale);
    }

    public function test_apply_to_writes_the_trimmed_name_code_and_locale_onto_the_user(): void
    {
        $user = new User('operator@pitlane.test', UserRole::Operator)->setName('Old')->setDriverCode('OLD');

        $profileFormData = new ProfileFormData();
        $profileFormData->name = '  Max Verstappen ';
        $profileFormData->driverCode = 'MAX';
        $profileFormData->locale = 'en';

        $profileFormData->applyTo($user);

        self::assertSame('Max Verstappen', $user->getName());
        self::assertSame('MAX', $user->getDriverCode());
        self::assertSame('en', $user->getLocale());
    }

    public function test_apply_to_clears_the_locale_when_none_is_chosen(): void
    {
        $user = new User('operator@pitlane.test', UserRole::Operator)->setLocale('en');

        $profileFormData = new ProfileFormData();
        $profileFormData->name = 'Max';
        $profileFormData->driverCode = 'MAX';

        $profileFormData->applyTo($user);

        self::assertNull($user->getLocale());
    }

    public function test_a_valid_profile_raises_no_violation(): void
    {
        self::assertSame([], $this->violations($this->validData()));
    }

    #[DataProvider('provideBlankNames')]
    public function test_a_blank_name_is_rejected(string $name): void
    {
        $profileFormData = $this->validData();
        $profileFormData->name = $name;

        self::assertSame(['name: This value should not be blank.'], $this->violations($profileFormData));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideBlankNames(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
    }

    public function test_a_name_of_fifty_characters_is_accepted(): void
    {
        $profileFormData = $this->validData();
        $profileFormData->name = str_repeat('a', 50);

        self::assertSame([], $this->violations($profileFormData));
    }

    public function test_a_name_longer_than_fifty_characters_is_rejected(): void
    {
        $profileFormData = $this->validData();
        $profileFormData->name = str_repeat('a', 51);

        self::assertSame(['name: This value is too long. It should have 50 characters or less.'], $this->violations($profileFormData));
    }

    public function test_a_blank_driver_code_is_rejected(): void
    {
        $profileFormData = $this->validData();
        $profileFormData->driverCode = '';

        self::assertContains('driverCode: This value should not be blank.', $this->violations($profileFormData));
    }

    #[DataProvider('provideMalformedCodes')]
    public function test_a_malformed_driver_code_is_rejected(string $driverCode): void
    {
        $profileFormData = $this->validData();
        $profileFormData->driverCode = $driverCode;

        self::assertSame(['driverCode: Use three letters, A to Z.'], $this->violations($profileFormData));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideMalformedCodes(): iterable
    {
        yield 'too short' => ['MA'];
        yield 'too long' => ['MAXX'];
        yield 'lowercase' => ['max'];
        yield 'digit' => ['MA1'];
    }

    public function test_an_enabled_locale_is_accepted(): void
    {
        $profileFormData = $this->validData();
        $profileFormData->locale = 'en';

        self::assertSame([], $this->violations($profileFormData));
    }

    public function test_a_locale_that_is_not_enabled_is_rejected(): void
    {
        $profileFormData = $this->validData();
        $profileFormData->locale = 'de';

        self::assertSame(['locale: Choose one of the available languages.'], $this->violations($profileFormData));
    }

    public function test_a_code_held_by_another_user_is_rejected(): void
    {
        $profileFormData = $this->validData();
        $profileFormData->userId = 7;

        self::assertSame(['driverCode: This driver code is already taken.'], $this->violations($profileFormData, $this->userWithId(9)));
    }

    public function test_keeping_the_own_code_raises_no_violation(): void
    {
        $profileFormData = $this->validData();
        $profileFormData->userId = 7;

        self::assertSame([], $this->violations($profileFormData, $this->userWithId(7)));
    }

    private function validData(): ProfileFormData
    {
        $profileFormData = new ProfileFormData();
        $profileFormData->name = 'Max Verstappen';
        $profileFormData->driverCode = 'MAX';

        return $profileFormData;
    }

    private function userWithId(int $id): User
    {
        $user = new User('holder@pitlane.test', UserRole::Operator);
        new ReflectionProperty(User::class, 'id')->setValue($user, $id);

        return $user;
    }

    /**
     * @return list<string> every violation as "propertyPath: message"
     */
    private function violations(ProfileFormData $profileFormData, ?User $codeHolder = null): array
    {
        $userRepository = self::createStub(UserRepositoryInterface::class);
        $userRepository->method('findOneBy')->willReturn($codeHolder);

        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->setConstraintValidatorFactory(new ConstraintValidatorFactory([
                UniqueDriverCodeValidator::class => new UniqueDriverCodeValidator($userRepository, PropertyAccess::createPropertyAccessor()),
                EnabledLocaleValidator::class => new EnabledLocaleValidator(['en']),
            ]))
            ->getValidator();

        $messages = [];
        foreach ($validator->validate($profileFormData) as $constraintViolation) {
            $messages[] = \sprintf('%s: %s', $constraintViolation->getPropertyPath(), $constraintViolation->getMessage());
        }

        return $messages;
    }
}
