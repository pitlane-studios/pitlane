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

namespace App\EventListener;

use App\Entity\User;
use App\Service\InstanceSettingsProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * Picks the interface language of each request. A signed-in user gets their own language, or the
 * instance default when they have none. A visitor (login and the other public pages) can pick one
 * with `?lang=`, kept in the session, and otherwise gets the instance default. A value that is not
 * an enabled locale is ignored, and `en` backs up an instance default that is no longer enabled.
 *
 * Runs just after the firewall (priority 8), so the signed-in user is known.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
final readonly class LocaleListener
{
    public const string QUERY_PARAMETER = 'lang';

    public const string SESSION_KEY = '_locale';

    private const string FALLBACK_LOCALE = 'en';

    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        private Security $security,
        private InstanceSettingsProviderInterface $instanceSettingsProvider,
        private LocaleSwitcher $localeSwitcher,
        #[Autowire('%kernel.enabled_locales%')]
        private array $enabledLocales,
    ) {
    }

    public function __invoke(RequestEvent $requestEvent): void
    {
        if (!$requestEvent->isMainRequest()) {
            return;
        }

        $request = $requestEvent->getRequest();
        $locale = $this->resolve($request);

        $request->setLocale($locale);
        $this->localeSwitcher->setLocale($locale);
    }

    private function resolve(Request $request): string
    {
        $user = $this->security->getUser();
        if ($user instanceof User) {
            return $this->enabledOrNull($user->getLocale()) ?? $this->instanceLocale();
        }

        $requestedLocale = $this->enabledOrNull($request->query->getString(self::QUERY_PARAMETER));
        if (null !== $requestedLocale) {
            $request->getSession()->set(self::SESSION_KEY, $requestedLocale);

            return $requestedLocale;
        }

        // Only read a session the visitor already has, so a plain visit does not start one.
        $sessionLocale = $request->hasPreviousSession() ? $request->getSession()->get(self::SESSION_KEY) : null;

        return $this->enabledOrNull(\is_string($sessionLocale) ? $sessionLocale : null) ?? $this->instanceLocale();
    }

    private function instanceLocale(): string
    {
        return $this->enabledOrNull($this->instanceSettingsProvider->get()->getDefaultLocale()) ?? self::FALLBACK_LOCALE;
    }

    private function enabledOrNull(?string $locale): ?string
    {
        return \in_array($locale, $this->enabledLocales, true) ? $locale : null;
    }
}
