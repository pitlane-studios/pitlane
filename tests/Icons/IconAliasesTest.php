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

namespace App\Tests\Icons;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Yaml\Yaml;
use Symfony\UX\Icons\Exception\IconNotFoundException;
use Symfony\UX\Icons\IconRendererInterface;

/**
 * Every design alias in config/packages/ux_icons.yaml must resolve to an SVG committed under
 * assets/icons: on-demand Iconify downloads are off, so a missing file fails here instead of
 * on a page.
 */
final class IconAliasesTest extends KernelTestCase
{
    /**
     * @throws IconNotFoundException
     */
    #[DataProvider('aliases')]
    public function test_alias_renders_a_committed_decorative_icon(string $alias): void
    {
        $iconRenderer = self::getContainer()->get(IconRendererInterface::class);

        $svg = $iconRenderer->renderIcon($alias);

        self::assertStringStartsWith(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="i" fill="currentColor" aria-hidden="true"><path ',
            $svg,
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function aliases(): iterable
    {
        $config = Yaml::parseFile(\sprintf('%s/config/packages/ux_icons.yaml', \dirname(__DIR__, 2)));
        self::assertIsArray($config);
        self::assertIsArray($config['ux_icons'] ?? null);
        self::assertIsArray($config['ux_icons']['aliases'] ?? null);

        foreach (array_keys($config['ux_icons']['aliases']) as $alias) {
            yield (string) $alias => [(string) $alias];
        }
    }
}
