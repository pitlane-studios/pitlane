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

namespace App\Tests\EventListener;

use App\Entity\InstanceSettings;
use App\Entity\User;
use App\Enum\UserRole;
use App\EventListener\LocaleListener;
use App\Service\InstanceSettingsProviderInterface;
use App\Tests\Support\ResetsDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Locale;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Translation\LocaleSwitcher;

final class LocaleListenerTest extends WebTestCase
{
    use ResetsDatabase;

    private EntityManagerInterface $entityManager;

    private KernelBrowser $kernelBrowser;

    private InstanceSettingsProviderInterface $instanceSettingsProvider;

    #[Override]
    protected function setUp(): void
    {
        $this->kernelBrowser = self::createClient();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->instanceSettingsProvider = self::getContainer()->get(InstanceSettingsProviderInterface::class);
        $this->truncateUsers($this->entityManager);
        $this->truncateInstanceSettings($this->entityManager);
    }

    public function test_a_user_with_a_french_language_gets_the_interface_in_french(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('fr'));

        $this->kernelBrowser->request('GET', '/account');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorTextContains('body', 'Tableau de bord');
        self::assertSelectorTextContains('body', 'Mon compte');
        self::assertSelectorTextContains('body', 'Se déconnecter');
        self::assertSame('fr', $this->kernelBrowser->getRequest()->getLocale());
    }

    public function test_a_user_with_an_english_language_keeps_english_whatever_the_instance_default(): void
    {
        $this->setInstanceLocale('fr');
        $this->kernelBrowser->loginUser($this->persistUser('en'));

        $this->kernelBrowser->request('GET', '/account');

        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('body', 'Account settings');
        self::assertSelectorTextNotContains('body', 'Mon compte');
    }

    public function test_a_user_without_a_language_follows_the_instance_default(): void
    {
        $this->setInstanceLocale('fr');
        $this->kernelBrowser->loginUser($this->persistUser(null));

        $this->kernelBrowser->request('GET', '/account');

        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorTextContains('body', 'Mon compte');
    }

    public function test_a_user_language_that_is_not_enabled_falls_back_to_the_instance_default(): void
    {
        $this->setInstanceLocale('fr');
        $this->kernelBrowser->loginUser($this->persistUser('de'));

        $this->kernelBrowser->request('GET', '/account');

        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorTextContains('body', 'Mon compte');
    }

    public function test_an_instance_default_that_is_not_enabled_falls_back_to_english(): void
    {
        $this->setInstanceLocale('de');
        $this->kernelBrowser->loginUser($this->persistUser(null));

        $this->kernelBrowser->request('GET', '/account');

        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('body', 'Account settings');
    }

    public function test_a_signed_in_user_ignores_the_lang_query_parameter(): void
    {
        $this->kernelBrowser->loginUser($this->persistUser('en'));

        $this->kernelBrowser->request('GET', '/account?lang=fr');

        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('body', 'Account settings');
    }

    public function test_a_visitor_without_a_choice_gets_the_instance_default(): void
    {
        $this->setInstanceLocale('fr');

        $this->kernelBrowser->request('GET', '/login');

        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorTextContains('button[type="submit"]', 'Se connecter');
    }

    public function test_a_visitor_without_a_choice_gets_english_when_the_instance_default_is_english(): void
    {
        $this->kernelBrowser->request('GET', '/login');

        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('button[type="submit"]', 'Sign in');
    }

    public function test_a_visitor_can_pick_french_with_the_lang_query_parameter(): void
    {
        $this->kernelBrowser->request('GET', '/login?lang=fr');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorTextContains('button[type="submit"]', 'Se connecter');
        self::assertSame('fr', $this->kernelBrowser->getRequest()->getSession()->get(LocaleListener::SESSION_KEY));
    }

    public function test_the_visitor_choice_is_kept_on_the_next_page(): void
    {
        $this->kernelBrowser->request('GET', '/login?lang=fr');

        $this->kernelBrowser->request('GET', '/login');

        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorTextContains('button[type="submit"]', 'Se connecter');
    }

    public function test_a_visitor_can_switch_back_to_english(): void
    {
        $this->kernelBrowser->request('GET', '/login?lang=fr');

        $this->kernelBrowser->request('GET', '/login?lang=en');

        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('button[type="submit"]', 'Sign in');
    }

    public function test_an_unknown_lang_query_parameter_is_ignored(): void
    {
        $this->kernelBrowser->request('GET', '/login?lang=xx');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('button[type="submit"]', 'Sign in');
    }

    public function test_an_unknown_lang_query_parameter_does_not_replace_the_visitor_choice(): void
    {
        $this->kernelBrowser->request('GET', '/login?lang=fr');

        $this->kernelBrowser->request('GET', '/login?lang=xx');

        self::assertSelectorExists('html[lang="fr"]');
    }

    public function test_the_login_page_offers_the_other_language_as_a_link(): void
    {
        $crawler = $this->kernelBrowser->request('GET', '/login');

        self::assertSame('Language', $crawler->filter('nav[aria-label="Language"]')->attr('aria-label'));
        self::assertSame('English', trim($crawler->filter('nav span[aria-current="true"]')->text()));
        self::assertSame('en', $crawler->filter('nav span[aria-current="true"]')->attr('lang'));
        self::assertCount(0, $crawler->filter('nav a[href="/login?lang=en"]'));
        $link = $crawler->filter('nav a[href="/login?lang=fr"]');
        self::assertCount(1, $link);
        self::assertSame('français', trim($link->text()));
        self::assertSame('fr', $link->attr('hreflang'));
        self::assertSame('fr', $link->attr('lang'));
    }

    public function test_the_login_page_in_french_labels_the_picker_and_links_to_english(): void
    {
        $crawler = $this->kernelBrowser->request('GET', '/login?lang=fr');

        self::assertCount(1, $crawler->filter('nav[aria-label="Langue"]'));
        self::assertSame('français', trim($crawler->filter('nav span[aria-current="true"]')->text()));
        self::assertCount(0, $crawler->filter('nav a[href="/login?lang=fr"]'));
        $link = $crawler->filter('nav a[href="/login?lang=en"]');
        self::assertCount(1, $link);
        self::assertSame('English', trim($link->text()));
        self::assertSame('en', $link->attr('hreflang'));
    }

    public function test_the_switcher_and_the_intl_default_follow_the_resolved_locale(): void
    {
        $localeSwitcher = new LocaleSwitcher('en', []);
        $listener = $this->listener(localeSwitcher: $localeSwitcher, user: $this->userWithLocale('fr'));
        $request = Request::create('/');

        $listener($this->event($request));

        self::assertSame('fr', $request->getLocale());
        self::assertSame('fr', $localeSwitcher->getLocale());
        self::assertSame('fr', Locale::getDefault());
    }

    public function test_a_sub_request_is_left_alone(): void
    {
        $localeSwitcher = new LocaleSwitcher('en', []);
        $instanceSettingsProvider = $this->createMock(InstanceSettingsProviderInterface::class);
        $instanceSettingsProvider->expects(self::never())->method('get');
        $listener = $this->listener(
            localeSwitcher: $localeSwitcher,
            user: $this->userWithLocale('fr'),
            instanceSettingsProvider: $instanceSettingsProvider,
        );
        $request = Request::create('/');

        $listener($this->event($request, HttpKernelInterface::SUB_REQUEST));

        self::assertSame('en', $request->getLocale());
        self::assertSame('en', $localeSwitcher->getLocale());
    }

    public function test_a_session_locale_that_is_not_a_string_is_ignored(): void
    {
        $request = $this->requestWithSessionLocale(42, withSessionCookie: true);
        $listener = $this->listener(instanceLocale: 'fr');

        $listener($this->event($request));

        self::assertSame('fr', $request->getLocale());
    }

    public function test_a_session_locale_that_is_not_enabled_is_ignored(): void
    {
        $request = $this->requestWithSessionLocale('de', withSessionCookie: true);
        $listener = $this->listener(instanceLocale: 'fr');

        $listener($this->event($request));

        self::assertSame('fr', $request->getLocale());
    }

    public function test_an_enabled_session_locale_wins_over_the_instance_default(): void
    {
        $request = $this->requestWithSessionLocale('fr', withSessionCookie: true);
        $listener = $this->listener(instanceLocale: 'en');

        $listener($this->event($request));

        self::assertSame('fr', $request->getLocale());
    }

    public function test_a_session_without_a_previous_session_cookie_is_not_read(): void
    {
        $request = $this->requestWithSessionLocale('fr', withSessionCookie: false);
        $listener = $this->listener(instanceLocale: 'en');

        $listener($this->event($request));

        self::assertSame('en', $request->getLocale());
    }

    public function test_a_visitor_without_a_session_gets_the_instance_default(): void
    {
        $request = Request::create('/login');
        $listener = $this->listener(instanceLocale: 'fr');

        $listener($this->event($request));

        self::assertSame('fr', $request->getLocale());
    }

    public function test_a_lang_query_parameter_is_stored_in_the_session(): void
    {
        $request = Request::create('/login?lang=fr');
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);
        $listener = $this->listener(instanceLocale: 'en');

        $listener($this->event($request));

        self::assertSame('fr', $request->getLocale());
        self::assertSame('fr', $session->get(LocaleListener::SESSION_KEY));
    }

    public function test_a_disabled_lang_query_parameter_is_not_stored_in_the_session(): void
    {
        $request = Request::create('/login?lang=de');
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);
        $listener = $this->listener(instanceLocale: 'en');

        $listener($this->event($request));

        self::assertSame('en', $request->getLocale());
        self::assertNull($session->get(LocaleListener::SESSION_KEY));
    }

    #[Override]
    protected function tearDown(): void
    {
        Locale::setDefault('en');
        $this->truncateUsers($this->entityManager);
        $this->truncateInstanceSettings($this->entityManager);
        parent::tearDown();
    }

    private function persistUser(?string $locale): User
    {
        $user = new User('operator@pitlane.test', UserRole::Operator);
        $user->setPassword('hashed-password');
        $user->setLocale($locale);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function setInstanceLocale(string $locale): void
    {
        $this->instanceSettingsProvider->save($this->instanceSettingsProvider->get()->setDefaultLocale($locale));
    }

    private function userWithLocale(?string $locale): User
    {
        return new User('operator@pitlane.test', UserRole::Operator)->setLocale($locale);
    }

    private function listener(
        ?LocaleSwitcher $localeSwitcher = null,
        ?User $user = null,
        string $instanceLocale = 'en',
        ?InstanceSettingsProviderInterface $instanceSettingsProvider = null,
    ): LocaleListener {
        $security = self::createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        if (!$instanceSettingsProvider instanceof InstanceSettingsProviderInterface) {
            $instanceSettingsProvider = self::createStub(InstanceSettingsProviderInterface::class);
            $instanceSettingsProvider->method('get')->willReturn(new InstanceSettings()->setDefaultLocale($instanceLocale));
        }

        return new LocaleListener(
            $security,
            $instanceSettingsProvider,
            $localeSwitcher ?? new LocaleSwitcher('en', []),
            ['en', 'fr'],
        );
    }

    private function event(Request $request, int $requestType = HttpKernelInterface::MAIN_REQUEST): RequestEvent
    {
        return new RequestEvent(self::createStub(HttpKernelInterface::class), $request, $requestType);
    }

    private function requestWithSessionLocale(int|string $value, bool $withSessionCookie): Request
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set(LocaleListener::SESSION_KEY, $value);

        $request = Request::create('/login');
        $request->setSession($session);
        if ($withSessionCookie) {
            $request->cookies->set($session->getName(), 'session-id');
        }

        return $request;
    }
}
