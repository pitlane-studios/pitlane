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

namespace App\Form;

use Override;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function Symfony\Component\String\u;

/**
 * A 3-letter driver code input: what the user types is trimmed and uppercased before validation,
 * so "mor " is stored as "MOR".
 *
 * @extends AbstractType<string>
 */
final class DriverCodeType extends AbstractType
{
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static fn (?string $driverCode): string => $driverCode ?? '',
            static fn (?string $driverCode): string => u($driverCode ?? '')->trim()->upper()->toString(),
        ));
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['empty_data' => '', 'attr' => ['maxlength' => 3, 'autocapitalize' => 'characters']]);
    }

    #[Override]
    public function getParent(): string
    {
        return TextType::class;
    }
}
