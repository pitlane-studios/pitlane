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

namespace App\Tests\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use App\Tests\Support\ResetsDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountControllerTest extends WebTestCase
{
    use ResetsDatabase;

    private const string CURRENT_PASSWORD = 'current-password';

    private const string READ_ONLY_NOTE = 'This account is read-only while you impersonate it';

    private EntityManagerInterface $entityManager;

    private KernelBrowser $kernelBrowser;

    private UserPasswordHasherInterface $userPasswordHasher;

    #[Override]
    protected function setUp(): void
    {
        $this->kernelBrowser = self::createClient();
        // Each test reads a form then posts it: keep one kernel so the stateless CSRF cookie stays
        // consistent across both requests.
        $this->kernelBrowser->disableReboot();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->userPasswordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $this->truncateUsers($this->entityManager);
    }

    public function test_the_account_page_prefills_the_current_email(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertResponseIsSuccessful();
        self::assertSame('operator@pitlane.test', $crawler->filter('input[name="account[email]"]')->attr('value'));
    }

    public function test_any_authenticated_role_can_reach_their_own_account_page(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test', UserRole::Operator));

        $this->kernelBrowser->request('GET', '/account');

        self::assertResponseIsSuccessful();
    }

    public function test_a_valid_update_changes_the_email(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm([
            'email' => 'renamed@pitlane.test',
            'currentPassword' => self::CURRENT_PASSWORD,
        ]);

        self::assertResponseRedirects('/account');
        $this->kernelBrowser->followRedirect();
        self::assertSelectorTextContains('body', 'Account updated.');

        $this->entityManager->clear();
        $updated = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $updated);
        self::assertSame('renamed@pitlane.test', $updated->getEmail());
    }

    public function test_a_valid_update_with_a_new_password_changes_the_password(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm([
            'email' => 'operator@pitlane.test',
            'currentPassword' => self::CURRENT_PASSWORD,
            'newPassword' => ['first' => 'Brand!New9Passw0rd', 'second' => 'Brand!New9Passw0rd'],
        ]);

        self::assertResponseRedirects('/account');

        $this->entityManager->clear();
        $updated = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $updated);
        self::assertTrue($this->userPasswordHasher->isPasswordValid($updated, 'Brand!New9Passw0rd'));
        self::assertFalse($this->userPasswordHasher->isPasswordValid($updated, self::CURRENT_PASSWORD));
    }

    public function test_leaving_the_new_password_blank_keeps_the_existing_password(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm([
            'email' => 'operator@pitlane.test',
            'currentPassword' => self::CURRENT_PASSWORD,
        ]);

        self::assertResponseRedirects('/account');

        $this->entityManager->clear();
        $updated = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $updated);
        self::assertTrue($this->userPasswordHasher->isPasswordValid($updated, self::CURRENT_PASSWORD));
    }

    public function test_a_wrong_current_password_is_rejected(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm([
            'email' => 'renamed@pitlane.test',
            'currentPassword' => 'not-the-right-password',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Current password is incorrect.');

        $this->entityManager->clear();
        $unchanged = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $unchanged);
        self::assertSame('operator@pitlane.test', $unchanged->getEmail());
    }

    public function test_a_short_new_password_is_rejected(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $this->submitAccountForm([
            'email' => 'operator@pitlane.test',
            'currentPassword' => self::CURRENT_PASSWORD,
            'newPassword' => ['first' => 'short', 'second' => 'short'],
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function test_mismatched_new_passwords_are_rejected(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm([
            'email' => 'operator@pitlane.test',
            'currentPassword' => self::CURRENT_PASSWORD,
            'newPassword' => ['first' => 'Brand!New9Passw0rd', 'second' => 'Diff3rent!Passw0rd'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The password fields must match.');

        $this->entityManager->clear();
        $unchanged = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $unchanged);
        self::assertTrue($this->userPasswordHasher->isPasswordValid($unchanged, self::CURRENT_PASSWORD));
    }

    public function test_the_account_page_prefills_the_profile_fields(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $user->setName('Max Verstappen')->setDriverCode('MAX')->setLocale('en');
        $this->entityManager->flush();
        $this->kernelBrowser->loginUser($user);

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertResponseIsSuccessful();
        self::assertSame('Max Verstappen', $crawler->filter('input[name="profile[name]"]')->attr('value'));
        self::assertSame('MAX', $crawler->filter('input[name="profile[driverCode]"]')->attr('value'));
        self::assertSame('en', $crawler->filter('select[name="profile[locale]"] option[selected]')->attr('value'));
        self::assertSelectorExists('button:contains("Save profile")');
    }

    public function test_a_new_account_shows_the_derived_name_and_driver_code(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertSame('operator', $crawler->filter('input[name="profile[name]"]')->attr('value'));
        self::assertSame('OPE', $crawler->filter('input[name="profile[driverCode]"]')->attr('value'));
    }

    public function test_a_valid_profile_update_saves_without_the_current_password(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitProfileForm(['name' => '  Max Verstappen ', 'driverCode' => 'mav', 'locale' => 'en']);

        self::assertResponseRedirects('/account');
        $this->kernelBrowser->followRedirect();
        self::assertSelectorTextContains('body', 'Profile updated.');

        $this->entityManager->clear();
        $updated = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $updated);
        self::assertSame('Max Verstappen', $updated->getName());
        self::assertSame('MAV', $updated->getDriverCode());
        self::assertSame('en', $updated->getLocale());
        self::assertSame('operator@pitlane.test', $updated->getEmail());
        self::assertTrue($this->userPasswordHasher->isPasswordValid($updated, self::CURRENT_PASSWORD));
    }

    public function test_an_empty_language_follows_the_instance_default(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $user->setLocale('en');

        $this->entityManager->flush();
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitProfileForm(['name' => 'Operator', 'driverCode' => 'OPE', 'locale' => '']);

        self::assertResponseRedirects('/account');

        $this->entityManager->clear();
        $updated = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $updated);
        self::assertNull($updated->getLocale());
    }

    public function test_keeping_the_own_driver_code_is_accepted(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $this->submitProfileForm(['name' => 'Renamed', 'driverCode' => 'OPE', 'locale' => '']);

        self::assertResponseRedirects('/account');
    }

    public function test_a_driver_code_held_by_another_user_is_rejected(): void
    {
        $this->persistUser('max@pitlane.test');
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitProfileForm(['name' => 'Operator', 'driverCode' => 'MAX', 'locale' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'This driver code is already taken.');

        $this->entityManager->clear();
        $unchanged = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $unchanged);
        self::assertSame('OPE', $unchanged->getDriverCode());
    }

    public function test_a_malformed_driver_code_is_rejected(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $this->submitProfileForm(['name' => 'Operator', 'driverCode' => 'A1', 'locale' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Use three letters, A to Z.');
    }

    public function test_a_blank_driver_code_is_rejected(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $this->submitProfileForm(['name' => 'Operator', 'driverCode' => '', 'locale' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'This value should not be blank.');
    }

    public function test_a_blank_name_is_rejected(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitProfileForm(['name' => '   ', 'driverCode' => 'OPE', 'locale' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'This value should not be blank.');

        $this->entityManager->clear();
        $unchanged = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $unchanged);
        self::assertSame('operator', $unchanged->getName());
    }

    public function test_a_language_that_is_not_enabled_is_rejected(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $this->submitProfileForm(['name' => 'Operator', 'driverCode' => 'OPE', 'locale' => 'de']);

        self::assertResponseStatusCodeSame(422);
    }

    public function test_saving_the_account_form_leaves_the_profile_untouched(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $id = (int) $user->getId();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm(['email' => 'renamed@pitlane.test', 'currentPassword' => self::CURRENT_PASSWORD]);

        self::assertResponseRedirects('/account');

        $this->entityManager->clear();
        $updated = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $updated);
        self::assertSame('operator', $updated->getName());
        self::assertSame('OPE', $updated->getDriverCode());
    }

    public function test_without_impersonation_the_account_page_has_no_read_only_note(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $this->kernelBrowser->request('GET', '/account');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('body', self::READ_ONLY_NOTE);
    }

    public function test_while_impersonating_the_account_page_is_read_only(): void
    {
        $this->persistUser('operator@pitlane.test');

        $crawler = $this->impersonate('operator@pitlane.test');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', self::READ_ONLY_NOTE);
        self::assertSame('disabled', $crawler->filter('input[name="profile[name]"]')->attr('disabled'));
        self::assertSame('disabled', $crawler->filter('input[name="account[email]"]')->attr('disabled'));
        self::assertCount(2, $crawler->filter('button[type="submit"][disabled]'));
    }

    /**
     * @param array<string, string> $payload
     */
    #[DataProvider('impersonatedPosts')]
    public function test_while_impersonating_saving_the_account_is_refused(string $formName, array $payload): void
    {
        $operator = $this->persistUser('operator@pitlane.test');
        $id = (int) $operator->getId();
        $this->impersonate('operator@pitlane.test');

        $this->kernelBrowser->request('POST', '/account', [$formName => $payload]);

        self::assertResponseStatusCodeSame(403);
        $this->entityManager->clear();
        $unchanged = $this->entityManager->getRepository(User::class)->find($id);
        self::assertInstanceOf(User::class, $unchanged);
        self::assertSame('operator', $unchanged->getName());
        self::assertSame('operator@pitlane.test', $unchanged->getEmail());
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function impersonatedPosts(): iterable
    {
        yield 'profile form' => ['profile', ['name' => 'Hijacked', 'driverCode' => 'HIJ', 'locale' => 'en']];
        yield 'account form' => ['account', ['email' => 'hijacked@pitlane.test', 'currentPassword' => self::CURRENT_PASSWORD]];
    }

    public function test_a_french_user_sees_the_profile_updated_flash_in_french(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $user->setLocale('fr');

        $this->entityManager->flush();
        $this->kernelBrowser->loginUser($user);

        $this->submitProfileForm(['name' => 'Operator', 'driverCode' => 'OPE', 'locale' => 'fr']);

        self::assertResponseRedirects('/account');
        $this->kernelBrowser->followRedirect();
        self::assertSelectorTextContains('body', 'Profil mis à jour.');
    }

    public function test_a_french_user_sees_the_account_updated_flash_in_french(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $user->setLocale('fr');

        $this->entityManager->flush();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm(['email' => 'renamed@pitlane.test', 'currentPassword' => self::CURRENT_PASSWORD]);

        self::assertResponseRedirects('/account');
        $this->kernelBrowser->followRedirect();
        self::assertSelectorTextContains('body', 'Compte mis à jour.');
    }

    public function test_a_french_user_sees_the_wrong_current_password_error_in_french(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $user->setLocale('fr');

        $this->entityManager->flush();
        $this->kernelBrowser->loginUser($user);

        $this->submitAccountForm(['email' => 'renamed@pitlane.test', 'currentPassword' => 'not-the-right-password']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Le mot de passe actuel est incorrect.');
    }

    public function test_the_language_placeholder_names_the_instance_language_in_french_for_a_french_user(): void
    {
        $user = $this->persistUser('operator@pitlane.test');
        $user->setLocale('fr');

        $this->entityManager->flush();
        $this->kernelBrowser->loginUser($user);

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertSame('Identique à l’instance (English)', trim($crawler->filter('select[name="profile[locale]"] option[value=""]')->text()));
    }

    public function test_the_language_placeholder_is_in_english_for_an_english_user(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test'));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertSame('Same as the instance (English)', trim($crawler->filter('select[name="profile[locale]"] option[value=""]')->text()));
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->truncateUsers($this->entityManager);
        parent::tearDown();
    }

    private function persistUser(string $email, UserRole $userRole = UserRole::Operator): User
    {
        $user = new User($email, $userRole);
        $user->setPassword($this->userPasswordHasher->hashPassword($user, self::CURRENT_PASSWORD));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Signs in as a fresh owner, then switches to the given user.
     */
    private function impersonate(string $email): Crawler
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));
        $this->kernelBrowser->request('GET', \sprintf('/account?_switch_user=%s', rawurlencode($email)));

        return $this->kernelBrowser->followRedirect();
    }

    /**
     * @param array<string, string|array{first: string, second: string}> $payload
     */
    private function submitAccountForm(array $payload): void
    {
        // Read the form first so the client holds the stateless CSRF cookie and its token.
        $crawler = $this->kernelBrowser->request('GET', '/account');
        $payload['_token'] = (string) $crawler->filter('input[name="account[_token]"]')->attr('value');

        $this->kernelBrowser->request('POST', '/account', ['account' => $payload]);
    }

    /**
     * @param array<string, string> $payload
     */
    private function submitProfileForm(array $payload): void
    {
        // Read the form first so the client holds the stateless CSRF cookie and its token.
        $crawler = $this->kernelBrowser->request('GET', '/account');
        $payload['_token'] = (string) $crawler->filter('input[name="profile[_token]"]')->attr('value');

        $this->kernelBrowser->request('POST', '/account', ['profile' => $payload]);
    }
}
