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

use App\Dto\ProfileFormData;
use App\Entity\InstanceSettings;
use App\Form\DriverCodeType;
use App\Form\ProfileType;
use App\Service\InstanceSettingsProviderInterface;
use Override;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Translation\TranslatableMessage;

#[AllowMockObjectsWithoutExpectations]
final class ProfileTypeTest extends TypeTestCase
{
    public function test_submitting_valid_data_maps_to_the_dto(): void
    {
        $form = $this->factory->create(ProfileType::class);

        $form->submit(['name' => 'Max Verstappen', 'driverCode' => ' max ', 'locale' => 'en']);

        self::assertTrue($form->isSynchronized());

        $profileFormData = $form->getData();
        self::assertInstanceOf(ProfileFormData::class, $profileFormData);
        self::assertSame('Max Verstappen', $profileFormData->name);
        self::assertSame('MAX', $profileFormData->driverCode);
        self::assertSame('en', $profileFormData->locale);
    }

    public function test_a_blank_locale_maps_to_null(): void
    {
        $form = $this->factory->create(ProfileType::class);

        $form->submit(['name' => 'Max', 'driverCode' => 'MAX', 'locale' => '']);

        $profileFormData = $form->getData();
        self::assertInstanceOf(ProfileFormData::class, $profileFormData);
        self::assertNull($profileFormData->locale);
    }

    public function test_missing_text_fields_map_to_empty_strings(): void
    {
        $form = $this->factory->create(ProfileType::class);

        $form->submit([]);

        $profileFormData = $form->getData();
        self::assertInstanceOf(ProfileFormData::class, $profileFormData);
        self::assertSame('', $profileFormData->name);
        self::assertSame('', $profileFormData->driverCode);
    }

    public function test_a_locale_that_is_not_enabled_is_not_accepted(): void
    {
        $form = $this->factory->create(ProfileType::class);

        $form->submit(['name' => 'Max', 'driverCode' => 'MAX', 'locale' => 'de']);

        self::assertFalse($form->get('locale')->isSynchronized());
    }

    public function test_it_has_the_name_driver_code_and_locale_fields(): void
    {
        $form = $this->factory->create(ProfileType::class);

        self::assertSame(['name', 'driverCode', 'locale'], array_keys($form->all()));
        self::assertInstanceOf(TextType::class, $form->get('name')->getConfig()->getType()->getInnerType());
        self::assertInstanceOf(DriverCodeType::class, $form->get('driverCode')->getConfig()->getType()->getInnerType());
        self::assertInstanceOf(ChoiceType::class, $form->get('locale')->getConfig()->getType()->getInnerType());
    }

    public function test_the_locale_choices_are_the_enabled_locales_named_in_their_own_language(): void
    {
        $formView = $this->factory->create(ProfileType::class)->createView();

        self::assertSame([['English', 'en']], $this->choicePairs($formView['locale']->vars['choices']));
        self::assertFalse($formView['locale']->vars['choice_translation_domain']);
    }

    public function test_every_enabled_locale_is_offered_in_its_own_language(): void
    {
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([new ProfileType(['en', 'fr'], $this->instanceSettingsProvider('en'))], []))
            ->getFormFactory();
        $formView = $formFactory->create(ProfileType::class)->createView();

        self::assertSame([['English', 'en'], ['français', 'fr']], $this->choicePairs($formView['locale']->vars['choices']));
    }

    public function test_the_locale_is_optional_with_an_instance_default_placeholder(): void
    {
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([new ProfileType(['en', 'fr'], $this->instanceSettingsProvider('fr'))], []))
            ->getFormFactory();
        $formView = $formFactory->create(ProfileType::class)->createView();

        self::assertFalse($formView['locale']->vars['required']);

        $placeholder = $formView['locale']->vars['placeholder'];
        self::assertInstanceOf(TranslatableMessage::class, $placeholder);
        self::assertSame('Same as the instance (%language%)', $placeholder->getMessage());
        self::assertSame(['%language%' => 'français'], $placeholder->getParameters());
    }

    public function test_the_placeholder_names_the_fallback_language_when_the_instance_default_is_not_enabled(): void
    {
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new PreloadedExtension([new ProfileType(['en', 'fr'], $this->instanceSettingsProvider('de'))], []))
            ->getFormFactory();
        $formView = $formFactory->create(ProfileType::class)->createView();

        $placeholder = $formView['locale']->vars['placeholder'];
        self::assertInstanceOf(TranslatableMessage::class, $placeholder);
        self::assertSame(['%language%' => 'English'], $placeholder->getParameters());
    }

    /**
     * @return list<PreloadedExtension>
     */
    #[Override]
    protected function getExtensions(): array
    {
        return [new PreloadedExtension([new ProfileType(['en'], $this->instanceSettingsProvider('fr'))], [])];
    }

    /**
     * @return list<array{string, string}> label and value of each choice
     */
    private function choicePairs(mixed $choices): array
    {
        self::assertIsArray($choices);

        $pairs = [];
        foreach ($choices as $choice) {
            self::assertInstanceOf(ChoiceView::class, $choice);
            self::assertIsString($choice->label);
            $pairs[] = [$choice->label, $choice->value];
        }

        return $pairs;
    }

    private function instanceSettingsProvider(string $defaultLocale): InstanceSettingsProviderInterface
    {
        $instanceSettingsProvider = self::createStub(InstanceSettingsProviderInterface::class);
        $instanceSettingsProvider->method('get')->willReturn(new InstanceSettings()->setDefaultLocale($defaultLocale));

        return $instanceSettingsProvider;
    }
}
