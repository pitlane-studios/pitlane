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

use App\Dto\ProfileFormData;
use App\EventListener\LocaleListener;
use App\Service\InstanceSettingsProviderInterface;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Intl\Languages;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * The /account profile: display name, driver code and interface language, saved without the
 * current password.
 *
 * @extends AbstractType<ProfileFormData>
 */
final class ProfileType extends AbstractType
{
    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire('%kernel.enabled_locales%')]
        private readonly array $enabledLocales,
        private readonly InstanceSettingsProviderInterface $instanceSettingsProvider,
    ) {
    }

    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // The language a user without a preference really gets: the instance default while it is
        // enabled, else the fallback (as LocaleListener resolves it).
        $instanceLocale = $this->instanceSettingsProvider->get()->getDefaultLocale();
        if (!\in_array($instanceLocale, $this->enabledLocales, true)) {
            $instanceLocale = LocaleListener::FALLBACK_LOCALE;
        }

        // Field labels live in the Twig template. Languages are named in their own language, and
        // the empty choice names the instance language a user without a preference gets.
        $builder
            ->add('name', TextType::class, ['empty_data' => ''])
            ->add('driverCode', DriverCodeType::class)
            ->add('locale', ChoiceType::class, [
                'choices' => array_combine(
                    array_map(static fn (string $locale): string => Languages::getName($locale, $locale), $this->enabledLocales),
                    $this->enabledLocales,
                ),
                // Each language is named in itself, never translated.
                'choice_translation_domain' => false,
                'required' => false,
                'placeholder' => new TranslatableMessage('Same as the instance (%language%)', [
                    '%language%' => Languages::getName($instanceLocale, $instanceLocale),
                ]),
            ]);
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ProfileFormData::class]);
    }
}
