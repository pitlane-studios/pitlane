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

namespace App\Twig\Components;

use App\Security\Voter\UserVoter;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * The app bar's page links: the single place that lists them, who may see each one and which
 * routes light it up as the current page.
 */
#[AsTwigComponent]
final readonly class AppNav
{
    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private RequestStack $requestStack,
    ) {
    }

    /**
     * The links the signed-in user may follow, in bar order. CONTENT, JOURNAL, SETTINGS and HELP
     * join this list once their pages exist.
     *
     * @return list<array{label: TranslatableMessage, route: string, current: bool}>
     */
    public function getLinks(): array
    {
        // Label, target route, voter attribute required to see the link (null: everyone), and
        // the route-name prefixes of the pages it stands for.
        $definitions = [
            [new TranslatableMessage('Servers'), 'app_dashboard_index', null, ['app_dashboard_', 'app_server_']],
            [new TranslatableMessage('Users'), 'app_user_index', UserVoter::LIST, ['app_user_']],
        ];

        $currentRoute = $this->requestStack->getCurrentRequest()?->attributes->getString('_route') ?? '';

        $links = [];
        foreach ($definitions as [$label, $route, $attribute, $sections]) {
            if (null !== $attribute && !$this->authorizationChecker->isGranted($attribute)) {
                continue;
            }

            $links[] = [
                'label' => $label,
                'route' => $route,
                'current' => array_any($sections, static fn (string $prefix): bool => str_starts_with($currentRoute, $prefix)),
            ];
        }

        return $links;
    }
}
