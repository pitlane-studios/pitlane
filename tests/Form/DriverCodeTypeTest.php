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

namespace App\Tests\Form;

use App\Form\DriverCodeType;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Test\TypeTestCase;

#[AllowMockObjectsWithoutExpectations]
final class DriverCodeTypeTest extends TypeTestCase
{
    #[DataProvider('provideSubmissions')]
    public function test_a_submitted_code_is_trimmed_and_uppercased(?string $submitted, string $expected): void
    {
        $form = $this->factory->create(DriverCodeType::class);

        $form->submit($submitted);

        self::assertTrue($form->isSynchronized());
        self::assertSame($expected, $form->getData());
    }

    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function provideSubmissions(): iterable
    {
        yield 'lowercase' => ['mor', 'MOR'];
        yield 'surrounding spaces' => ['  mor ', 'MOR'];
        yield 'already uppercase' => ['MOR', 'MOR'];
        yield 'blank' => ['   ', ''];
        yield 'null' => [null, ''];
    }

    public function test_a_null_model_value_is_shown_as_an_empty_string(): void
    {
        $form = $this->factory->create(DriverCodeType::class);

        self::assertSame('', $form->getNormData());
    }

    public function test_a_model_value_is_shown_unchanged(): void
    {
        $form = $this->factory->create(DriverCodeType::class, 'MOR');

        self::assertSame('MOR', $form->getNormData());
    }

    public function test_it_is_a_text_input_limited_to_three_capitalised_characters(): void
    {
        $form = $this->factory->create(DriverCodeType::class);

        self::assertSame(TextType::class, new DriverCodeType()->getParent());
        self::assertSame('', $form->getConfig()->getOption('empty_data'));
        self::assertSame(['maxlength' => 3, 'autocapitalize' => 'characters'], $form->getConfig()->getOption('attr'));
    }
}
