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

namespace App\Tests\Twig\Components;

use App\Entity\User;
use App\Enum\UserRole;
use App\Service\DockerServiceInterface;
use App\Twig\Components\DockerBanner;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

final class DockerBannerTest extends KernelTestCase
{
    use InteractsWithTwigComponents;

    private const string FULL_TEXT = 'Docker is not responding. Server statuses are unknown and server actions are disabled until it is back.';

    private const string SHORT_TEXT = 'Docker is not responding.';

    private const string OWNER_HINT = 'Check that Docker is running on the host.';

    private const string OTHERS_HINT = 'Tell the owner of this Pitlane instance.';

    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();
    }

    public function test_the_banner_is_hidden_while_docker_answers(): void
    {
        $this->stubDocker(reachable: true);
        $this->signIn(UserRole::Owner);

        $html = $this->renderTwigComponent('DockerBanner', ['full' => true])->toString();

        self::assertSame('', trim($html));
    }

    public function test_the_full_banner_says_server_actions_are_disabled(): void
    {
        $this->stubDocker(reachable: false);
        $this->signIn(UserRole::Owner);

        $html = $this->renderTwigComponent('DockerBanner', ['full' => true])->toString();

        self::assertStringContainsString(self::FULL_TEXT, $html);
        self::assertStringContainsString('aria-label="Docker status"', $html);
    }

    public function test_the_short_banner_only_says_docker_is_not_responding(): void
    {
        $this->stubDocker(reachable: false);
        $this->signIn(UserRole::Owner);

        $html = $this->renderTwigComponent('DockerBanner', ['full' => false])->toString();

        self::assertStringContainsString(self::SHORT_TEXT, $html);
        self::assertStringNotContainsString('server actions are disabled', $html);
    }

    public function test_the_banner_defaults_to_short(): void
    {
        $this->stubDocker(reachable: false);
        $this->signIn(UserRole::Owner);

        $html = $this->renderTwigComponent('DockerBanner')->toString();

        self::assertStringContainsString(self::SHORT_TEXT, $html);
        self::assertStringNotContainsString('server actions are disabled', $html);
    }

    public function test_the_owner_is_told_to_check_the_host(): void
    {
        $this->stubDocker(reachable: false);
        $this->signIn(UserRole::Owner);

        $html = $this->renderTwigComponent('DockerBanner')->toString();

        self::assertStringContainsString(self::OWNER_HINT, $html);
        self::assertStringNotContainsString(self::OTHERS_HINT, $html);
    }

    #[DataProvider('nonOwnerRoleProvider')]
    public function test_everyone_else_is_told_to_tell_the_owner(UserRole $userRole): void
    {
        $this->stubDocker(reachable: false);
        $this->signIn($userRole);

        $html = $this->renderTwigComponent('DockerBanner')->toString();

        self::assertStringContainsString(self::OTHERS_HINT, $html);
        self::assertStringNotContainsString(self::OWNER_HINT, $html);
    }

    /**
     * @return iterable<string, array{UserRole}>
     */
    public static function nonOwnerRoleProvider(): iterable
    {
        yield 'admin' => [UserRole::Admin];
        yield 'operator' => [UserRole::Operator];
    }

    #[DataProvider('reachableProvider')]
    public function test_reachability_comes_from_the_docker_service(bool $reachable): void
    {
        $dockerService = self::createStub(DockerServiceInterface::class);
        $dockerService->method('isReachable')->willReturn($reachable);

        self::assertSame($reachable, new DockerBanner($dockerService)->isReachable());
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function reachableProvider(): iterable
    {
        yield 'reachable' => [true];
        yield 'unreachable' => [false];
    }

    private function stubDocker(bool $reachable): void
    {
        $dockerService = self::createStub(DockerServiceInterface::class);
        $dockerService->method('isReachable')->willReturn($reachable);
        self::getContainer()->set(DockerServiceInterface::class, $dockerService);
    }

    private function signIn(UserRole $userRole): void
    {
        $user = new User('user@pitlane.test', $userRole);
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }
}
