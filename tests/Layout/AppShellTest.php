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

namespace App\Tests\Layout;

use App\Entity\User;
use App\Enum\UserRole;
use App\Service\DockerServiceInterface;
use App\Tests\Support\ResetsDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The app shell every signed-in page shares: skip link, app bar, user menu, banners and flashes.
 */
final class AppShellTest extends WebTestCase
{
    use ResetsDatabase;

    private const string FULL_DOCKER_TEXT = 'Docker is not responding. Server statuses are unknown and server actions are disabled until it is back.';

    private const string SHORT_DOCKER_TEXT = 'Docker is not responding.';

    private bool $dockerReachable = true;

    private EntityManagerInterface $entityManager;

    private KernelBrowser $kernelBrowser;

    #[Override]
    protected function setUp(): void
    {
        $this->kernelBrowser = self::createClient();
        // Several requests share one kernel so the Docker stub, the session and the CSRF cookie persist.
        $this->kernelBrowser->disableReboot();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->truncateUsers($this->entityManager);
        $this->truncateServers($this->entityManager);
        $this->stubDocker();
    }

    public function test_the_skip_link_is_the_first_focusable_element_and_targets_the_content(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        $firstFocusable = $crawler->filter('body a[href], body button, body input, body select, body textarea')->first();
        self::assertSame('a', $firstFocusable->nodeName());
        self::assertSame('#content', $firstFocusable->attr('href'));
        self::assertSame('Skip to content', trim($firstFocusable->text()));
        self::assertCount(1, $crawler->filter('main#content[tabindex="-1"]'));
    }

    public function test_the_user_menu_trigger_shows_the_driver_code_and_the_name(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner, 'Ada Owner', 'ADA'));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        $trigger = $crawler->filter('header button[aria-controls="user-menu"]');
        self::assertCount(1, $trigger);
        self::assertSame('ADA', trim($trigger->filter('span')->eq(0)->text()));
        self::assertSame('Ada Owner', trim($trigger->filter('span')->eq(1)->text()));
    }

    public function test_the_user_menu_lists_identity_account_language_and_sign_out(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('admin@pitlane.test', UserRole::Admin, 'Ada Admin', 'ADA'));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        $menu = $crawler->filter('#user-menu');
        self::assertSame('Ada Admin', trim($menu->filter('p span')->eq(0)->text()));
        self::assertSame('admin@pitlane.test · Admin', trim($menu->filter('p span')->eq(1)->text()));
        self::assertSame('My account', trim($menu->filter('a[href="/account"]')->text()));
        self::assertSame('Language', trim($menu->filter('a[href="/account#language"]')->text()));
        $logout = $menu->filter('form[action="/logout"]');
        self::assertCount(1, $logout);
        self::assertSame('post', $logout->attr('method'));
        self::assertNotSame('', (string) $logout->filter('input[name="_csrf_token"]')->attr('value'));
        self::assertSame('Sign out', trim($logout->filter('button[type="submit"]')->text()));
    }

    public function test_the_account_page_has_the_language_anchor_the_menu_links_to(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertCount(1, $crawler->filter('#language'));
    }

    public function test_an_operator_only_sees_the_servers_link(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test', UserRole::Operator));

        $crawler = $this->kernelBrowser->request('GET', '/');

        self::assertSame(['Servers'], $this->navLabels($crawler));
        self::assertSame('/', $crawler->filter('header > nav a')->attr('href'));
        self::assertCount(0, $crawler->filter('header a[href="/users"]'));
    }

    public function test_an_admin_sees_the_servers_and_users_links(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('admin@pitlane.test', UserRole::Admin));

        $crawler = $this->kernelBrowser->request('GET', '/');

        self::assertSame(['Servers', 'Users'], $this->navLabels($crawler));
    }

    #[DataProvider('currentPageProvider')]
    public function test_an_owner_sees_servers_and_users_with_the_current_one_marked(string $path, string $current): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', $path);

        self::assertResponseIsSuccessful();
        self::assertSame(['Servers', 'Users'], $this->navLabels($crawler));
        self::assertSame('/users', $crawler->filter('header > nav a')->eq(1)->attr('href'));
        $marked = $crawler->filter('header > nav a[aria-current="page"]');
        self::assertCount(1, $marked);
        self::assertSame($current, trim($marked->text()));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function currentPageProvider(): iterable
    {
        yield 'dashboard' => ['/', 'Servers'];
        yield 'new server' => ['/server/new', 'Servers'];
        yield 'users' => ['/users', 'Users'];
    }

    public function test_no_link_is_marked_current_on_the_account_page(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertCount(0, $crawler->filter('[aria-current="page"]'));
    }

    public function test_the_impersonation_banner_names_both_accounts_and_offers_the_exit(): void
    {
        $crawler = $this->impersonateOperator();

        $banner = $crawler->filter('body > section[aria-label="Impersonation"]');
        self::assertCount(1, $banner);
        self::assertStringContainsString('Viewing as', $banner->text());
        self::assertStringContainsString('OWN', $banner->text());
        self::assertStringContainsString('OPE', $banner->text());
        self::assertStringContainsString('Olive Operator', $banner->text());
        self::assertStringNotContainsString('operator@pitlane.test', $banner->text());
        $exit = $banner->filter('a');
        self::assertCount(1, $exit);
        self::assertSame('/?_switch_user=_exit', $exit->attr('href'));
        self::assertStringContainsString('Exit impersonation', $exit->text());
    }

    public function test_the_user_menu_offers_the_exit_instead_of_sign_out_while_impersonating(): void
    {
        $crawler = $this->impersonateOperator();

        self::assertCount(0, $crawler->filter('form[action="/logout"]'));
        self::assertStringNotContainsString('Sign out', (string) $this->kernelBrowser->getResponse()->getContent());
        self::assertSame('OPE', trim($crawler->filter('header button[aria-controls="user-menu"] span')->eq(0)->text()));
        $exit = $crawler->filter('#user-menu a[href="/?_switch_user=_exit"]');
        self::assertCount(1, $exit);
        self::assertSame('Exit impersonation', trim($exit->text()));
    }

    public function test_an_owner_impersonating_an_operator_sees_the_operator_links(): void
    {
        $crawler = $this->impersonateOperator();

        self::assertSame(['Servers'], $this->navLabels($crawler));
    }

    public function test_the_impersonation_exit_link_restores_the_owner(): void
    {
        $this->impersonateOperator();

        $this->kernelBrowser->request('GET', '/?_switch_user=_exit');
        $crawler = $this->kernelBrowser->followRedirect();

        self::assertCount(0, $crawler->filter('section[aria-label="Impersonation"]'));
        self::assertCount(1, $crawler->filter('form[action="/logout"]'));
        self::assertSame(['Servers', 'Users'], $this->navLabels($crawler));
    }

    public function test_there_is_no_impersonation_banner_outside_an_impersonation(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', '/');

        self::assertCount(0, $crawler->filter('section[aria-label="Impersonation"]'));
    }

    public function test_the_impersonation_banner_stacks_above_the_docker_banner(): void
    {
        $this->dockerReachable = false;

        $crawler = $this->impersonateOperator();

        $labels = $crawler->filter('body > section')->each(static fn (Crawler $section): string => (string) $section->attr('aria-label'));
        self::assertSame(['Impersonation', 'Docker status'], $labels);
    }

    public function test_no_docker_banner_shows_while_docker_answers(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', '/');

        self::assertCount(0, $crawler->filter('section[aria-label="Docker status"]'));
    }

    #[DataProvider('fullDockerBannerPageProvider')]
    public function test_pages_that_depend_on_docker_get_the_full_docker_banner(string $path): void
    {
        $this->dockerReachable = false;
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', $path);

        $banner = $crawler->filter('section[aria-label="Docker status"]');
        self::assertCount(1, $banner);
        self::assertStringContainsString(self::FULL_DOCKER_TEXT, $banner->text());
        self::assertStringContainsString('Check that Docker is running on the host.', $banner->text());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fullDockerBannerPageProvider(): iterable
    {
        yield 'dashboard' => ['/'];
        yield 'new server' => ['/server/new'];
    }

    #[DataProvider('shortDockerBannerPageProvider')]
    public function test_other_pages_get_the_short_docker_banner(string $path): void
    {
        $this->dockerReachable = false;
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', $path);

        $banner = $crawler->filter('section[aria-label="Docker status"]');
        self::assertCount(1, $banner);
        self::assertStringContainsString(self::SHORT_DOCKER_TEXT, $banner->text());
        self::assertStringNotContainsString('server actions are disabled', $banner->text());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function shortDockerBannerPageProvider(): iterable
    {
        yield 'users' => ['/users'];
        yield 'account' => ['/account'];
    }

    public function test_an_operator_is_told_to_tell_the_owner_when_docker_is_down(): void
    {
        $this->dockerReachable = false;
        $this->kernelBrowser->loginUser($this->persistUser('operator@pitlane.test', UserRole::Operator));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        $banner = $crawler->filter('section[aria-label="Docker status"]');
        self::assertStringContainsString('Tell the owner of this Pitlane instance.', $banner->text());
        self::assertStringNotContainsString('Check that Docker is running on the host.', $banner->text());
    }

    public function test_a_success_flash_is_a_status_with_a_close_button(): void
    {
        $crawler = $this->deleteOperatorAsOwner('owner@pitlane.test', null);

        $flash = $crawler->filter('.flash-zone .flash');
        self::assertCount(1, $flash);
        self::assertSame('status', $flash->attr('role'));
        self::assertStringNotContainsString('flash--error', (string) $flash->attr('class'));
        self::assertStringContainsString('User "operator@pitlane.test" deleted.', $flash->text());
        self::assertSame('Close', trim($flash->filter('button.close')->text()));
    }

    public function test_an_error_flash_is_an_alert_with_the_error_class(): void
    {
        $operator = $this->persistUser('operator@pitlane.test', UserRole::Operator, driverCode: 'OPR');
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner, driverCode: 'OWN'));

        $this->kernelBrowser->request('POST', \sprintf('/users/%d/delete', (int) $operator->getId()), ['_csrf_token' => 'forged-token']);

        $crawler = $this->kernelBrowser->followRedirect();

        $flash = $crawler->filter('.flash-zone .flash');
        self::assertCount(1, $flash);
        self::assertSame('alert', $flash->attr('role'));
        self::assertStringContainsString('flash--error', (string) $flash->attr('class'));
        self::assertStringContainsString('Invalid CSRF token, please retry.', $flash->text());
        self::assertSame('Close', trim($flash->filter('button.close')->text()));
    }

    public function test_no_flash_zone_renders_without_a_flash(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner));

        $crawler = $this->kernelBrowser->request('GET', '/users');

        self::assertCount(0, $crawler->filter('.flash-zone'));
    }

    public function test_the_close_button_is_translated_for_a_french_user(): void
    {
        $crawler = $this->deleteOperatorAsOwner('owner@pitlane.test', 'fr');

        self::assertSame('Fermer', trim($crawler->filter('.flash button.close')->text()));
    }

    public function test_the_login_page_uses_the_minimal_layout(): void
    {
        $crawler = $this->kernelBrowser->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('header'));
        self::assertCount(0, $crawler->filter('nav[aria-label="Main navigation"]'));
        self::assertCount(0, $crawler->filter('#user-menu'));
        self::assertCount(1, $crawler->filter('main#content'));
        self::assertCount(1, $crawler->filter('nav[aria-label="Language"]'));
    }

    public function test_a_french_user_sees_the_shell_in_french(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner, 'Ada Owner', 'ADA', 'fr'));

        $crawler = $this->kernelBrowser->request('GET', '/account');

        self::assertSame('Aller au contenu', trim($crawler->filter('a[href="#content"]')->text()));
        self::assertSame(['Serveurs', 'Utilisateurs'], $this->navLabels($crawler));
        self::assertSame('Mon compte', trim($crawler->filter('#user-menu a[href="/account"]')->text()));
        self::assertSame('Langue', trim($crawler->filter('#user-menu a[href="/account#language"]')->text()));
        self::assertSame('owner@pitlane.test · Propriétaire', trim($crawler->filter('#user-menu p span')->eq(1)->text()));
        self::assertSame('Se déconnecter', trim($crawler->filter('#user-menu form button')->text()));
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->truncateUsers($this->entityManager);
        $this->truncateServers($this->entityManager);
        parent::tearDown();
    }

    /**
     * @return list<string>
     */
    private function navLabels(Crawler $crawler): array
    {
        return $crawler->filter('header > nav a')->each(static fn (Crawler $link): string => trim($link->text()));
    }

    private function impersonateOperator(): Crawler
    {
        $this->persistUser('operator@pitlane.test', UserRole::Operator, 'Olive Operator', 'OPE');
        $this->kernelBrowser->loginUser($this->persistUser('owner@pitlane.test', UserRole::Owner, 'Ada Owner', 'OWN'));

        $this->kernelBrowser->request('GET', '/?_switch_user=operator@pitlane.test');

        return $this->kernelBrowser->followRedirect();
    }

    private function deleteOperatorAsOwner(string $ownerEmail, ?string $ownerLocale): Crawler
    {
        $operator = $this->persistUser('operator@pitlane.test', UserRole::Operator, driverCode: 'OPR');
        $owner = $this->persistUser($ownerEmail, UserRole::Owner, driverCode: 'OWN');
        $owner->setLocale($ownerLocale);

        $this->entityManager->flush();
        $this->kernelBrowser->loginUser($owner);

        $actionPath = \sprintf('/users/%d/delete', (int) $operator->getId());
        $index = $this->kernelBrowser->request('GET', '/users');
        $token = (string) $index->filter(\sprintf('form[action="%s"] input[name="_csrf_token"]', $actionPath))->attr('value');
        $this->kernelBrowser->request('POST', $actionPath, ['_csrf_token' => $token]);

        return $this->kernelBrowser->followRedirect();
    }

    /**
     * The container refuses a second stub once the service is used, so the stub reads the flag a test flips.
     */
    private function stubDocker(): void
    {
        $dockerService = self::createStub(DockerServiceInterface::class);
        $dockerService->method('isReachable')->willReturnCallback(fn (): bool => $this->dockerReachable);
        $dockerService->method('getBulkStatus')->willReturn([]);
        self::getContainer()->set(DockerServiceInterface::class, $dockerService);
    }

    private function persistUser(string $email, UserRole $userRole, string $name = 'Test Person', string $driverCode = 'TST', ?string $locale = null): User
    {
        $user = new User($email, $userRole);
        $user->setPassword('hashed-password');
        $user->setName($name);
        $user->setDriverCode($driverCode);
        $user->setLocale($locale);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
