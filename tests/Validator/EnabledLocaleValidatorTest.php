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

use App\Validator\EnabledLocale;
use App\Validator\EnabledLocaleValidator;
use Override;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/**
 * @extends ConstraintValidatorTestCase<EnabledLocaleValidator>
 */
final class EnabledLocaleValidatorTest extends ConstraintValidatorTestCase
{
    public function test_null_raises_no_violation(): void
    {
        $this->validator->validate(null, new EnabledLocale());

        $this->assertNoViolation();
    }

    public function test_an_enabled_locale_raises_no_violation(): void
    {
        $this->validator->validate('en', new EnabledLocale());

        $this->assertNoViolation();
    }

    public function test_another_locale_raises_a_violation(): void
    {
        $this->validator->validate('de', new EnabledLocale());

        $this->buildViolation('Choose one of the available languages.')->assertRaised();
    }

    public function test_an_empty_string_raises_a_violation(): void
    {
        $this->validator->validate('', new EnabledLocale());

        $this->buildViolation('Choose one of the available languages.')->assertRaised();
    }

    public function test_a_non_string_value_raises_a_violation(): void
    {
        $this->validator->validate(0, new EnabledLocale());

        $this->buildViolation('Choose one of the available languages.')->assertRaised();
    }

    public function test_the_match_is_case_sensitive(): void
    {
        $this->validator->validate('EN', new EnabledLocale());

        $this->buildViolation('Choose one of the available languages.')->assertRaised();
    }

    public function test_a_foreign_constraint_is_rejected(): void
    {
        $this->expectException(UnexpectedTypeException::class);

        $this->validator->validate('en', new NotBlank());
    }

    #[Override]
    protected function createValidator(): ConstraintValidatorInterface
    {
        return new EnabledLocaleValidator(['en']);
    }
}
