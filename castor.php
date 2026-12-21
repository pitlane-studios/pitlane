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

use Castor\Attribute\AsArgsAfterOptionEnd;
use Castor\Attribute\AsTask;

use function Castor\fs;
use function Castor\io;
use function Castor\run;

if (!defined('CASTOR_USE_CHDIR')) {
    define('CASTOR_USE_CHDIR', true);
}

#[AsTask(name: 'setup', description: 'First-run bootstrap: build images, start services, build assets, load fixtures')]
function setup(): void
{
    build();
    up();
    // vendor/ is gitignored and the app image ships none, so a fresh clone has no dependencies yet.
    composerInstall();
    run('docker compose exec app bin/console tailwind:build');
    seedContent();
    fixtures();
}

#[AsTask(name: 'content:seed', description: 'Seed AC_CONTENT_DIR with non-copyright placeholder content for local dev')]
function contentSeed(): void
{
    seedContent();
}

#[AsTask(name: 'build', description: 'Build the Docker images')]
function build(): void
{
    run('docker compose build --pull --no-cache');

    // The managed game-server image (ac-server/Dockerfile) is not a compose service, so build it
    // separately; its tag must match DockerService::IMAGE ('ac-server:latest'). It fetches the
    // Assetto Corsa dedicated-server files via SteamCMD at build time rather than shipping them, but
    // AppID 302550 rejects anonymous access — export STEAM_USER/STEAM_PASSWORD (an account that owns
    // Assetto Corsa) before running this task.
    $arguments = ['--build-arg', sprintf('BUILD_DATE=%s', gmdate('Y-m-d\TH:i:s\Z'))];

    // SteamCMD and acServer both crash under Docker Desktop's x86 emulation on Apple Silicon, and
    // SteamCMD cannot log in without both credentials, so those hosts get the placeholder acServer.
    $arm64Host = in_array(php_uname('m'), ['arm64', 'aarch64'], true);
    $steamCredentialsMissing = in_array(getenv('STEAM_USER'), [false, ''], true) || in_array(getenv('STEAM_PASSWORD'), [false, ''], true);
    if ($arm64Host || $steamCredentialsMissing) {
        io()->warning(sprintf('Building ac-server:latest with the placeholder acServer (%s): servers start and stop, but no game server runs.', $arm64Host ? 'arm64 host' : 'STEAM_USER or STEAM_PASSWORD not set'));
        $arguments[] = '--build-context';
        $arguments[] = 'ac-server-files=ac-server/stub';
    } else {
        $arguments[] = '--secret';
        $arguments[] = 'id=steam_user,env=STEAM_USER';
        $arguments[] = '--secret';
        $arguments[] = 'id=steam_password,env=STEAM_PASSWORD';
        // Secrets are not part of the cache key, so a cached SteamCMD layer would never pick up a new
        // dedicated-server release; rerun that stage on every build.
        $arguments[] = '--no-cache-filter';
        $arguments[] = 'steamcmd';
    }

    run(['docker', 'build', '--pull', ...$arguments, '-t', 'ac-server:latest', 'ac-server']);
}

#[AsTask(name: 'up', description: 'Start the dev services (app, database, mailer)')]
function up(): void
{
    // The daemon creates missing bind-mount sources as root, which on a Linux host leaves the operator
    // unable to write their own content dir; create them first so they belong to the host user.
    fs()->mkdir(['var/ac-content', 'var/ac-servers']);
    run('docker compose up --wait --build');
}

#[AsTask(name: 'down', description: 'Stop all containers and remove orphans')]
function down(): void
{
    run('docker compose down --remove-orphans');
}

#[AsTask(name: 'tailwind', description: 'Watch and rebuild the Tailwind CSS during development')]
function tailwind(): void
{
    run('docker compose exec app bin/console tailwind:build --watch');
}

#[AsTask(name: 'fixtures', description: 'Reset the database and load dev fixtures')]
function fixtures(): void
{
    loadFixtures();
}

#[AsTask(name: 'fixtures:append', description: 'Load dev fixtures without resetting the database')]
function fixturesAppend(): void
{
    loadFixtures(appendMode: true);
}

#[AsTask(name: 'lint', description: 'Check code style and analyze code, without the tests')]
function lint(): void
{
    runCodeQualityTools();
    io()->success('Linting complete.');
}

#[AsTask(name: 'lint:fix', description: 'Fix code style and apply refactorings, without the tests')]
function fix(): void
{
    runCodeQualityTools(fixMode: true);
    io()->success('Fixing complete.');
}

#[AsTask(name: 'test', description: 'Run PHPUnit with the 100% coverage gate, then Infection')]
function test(): void
{
    runTests();
    io()->success('Tests complete.');
}

#[AsTask(name: 'check', description: 'Run every CI gate: lint, then the tests')]
function check(): void
{
    runCodeQualityTools();
    runTests();
    io()->success('Every gate passed.');
}

#[AsTask(name: 'phpstan', description: 'Run PHPStan static analysis')]
function phpstan(): void
{
    runPhpStan();
}

#[AsTask(name: 'cs', description: 'Check code style with PHP-CS-Fixer')]
function cs(): void
{
    runCsFixer();
}

#[AsTask(name: 'cs:fix', description: 'Fix code style with PHP-CS-Fixer')]
function csFix(): void
{
    runCsFixer(fixMode: true);
}

#[AsTask(name: 'rector', description: 'Check refactorings with Rector')]
function rector(): void
{
    runRector();
}

#[AsTask(name: 'rector:fix', description: 'Apply refactorings with Rector')]
function rectorFix(): void
{
    runRector(fixMode: true);
}

/**
 * @param list<string> $phpunitArgs extra arguments forwarded to PHPUnit, e.g. `castor phpunit -- --filter Foo`
 */
#[AsTask(name: 'phpunit', description: 'Run PHPUnit tests with coverage check (pass extra args after --)')]
function phpunit(
    #[AsArgsAfterOptionEnd]
    array $phpunitArgs = [],
): void {
    // A filtered run cannot reach 100% line coverage, so the gate only makes sense on a full run.
    runPhpunitTestsWithCoverageCheck(withCoverage: [] === $phpunitArgs, extraArgs: $phpunitArgs);
}

/**
 * @param list<string> $phpunitArgs extra arguments forwarded to PHPUnit, e.g. `castor phpunit:no-coverage -- --filter Foo`
 */
#[AsTask(name: 'phpunit:no-coverage', description: 'Run PHPUnit tests without coverage check (pass extra args after --)')]
function phpunitNoCoverage(
    #[AsArgsAfterOptionEnd]
    array $phpunitArgs = [],
): void {
    runPhpunitTestsWithCoverageCheck(withCoverage: false, extraArgs: $phpunitArgs);
}

/**
 * @param list<string> $infectionArgs extra arguments forwarded to Infection, e.g. `castor infection -- --filter=src/Foo.php`
 */
#[AsTask(name: 'infection', description: 'Run Infection mutation testing on the whole project (pass extra args after --)')]
function infection(
    #[AsArgsAfterOptionEnd]
    array $infectionArgs = [],
): void {
    runInfection(extraArgs: $infectionArgs);
}

/**
 * @param list<string> $infectionArgs extra arguments forwarded to Infection, e.g. `castor infection:diff -- --filter=src/Foo.php`
 */
#[AsTask(name: 'infection:diff', description: 'Run Infection mutation testing on changed lines only (pass extra args after --)')]
function infectionDiff(
    string $target = 'main',
    #[AsArgsAfterOptionEnd]
    array $infectionArgs = [],
): void {
    runInfection(diff: true, target: $target, extraArgs: $infectionArgs);
}

#[AsTask(name: 'composer:update', description: 'Update composer dependencies')]
function composerUpdate(bool $lockUpdate = false): void
{
    runComposerUpdate(lockUpdate: $lockUpdate);
}

#[AsTask(name: 'composer:update-lock', description: 'Update composer.lock only')]
function composerUpdateLock(): void
{
    runComposerUpdate(lockUpdate: true);
}

function runComposerUpdate(bool $lockUpdate = false): void
{
    run('docker compose exec app composer update'.($lockUpdate ? ' --lock' : ''));
}

#[AsTask(name: 'composer:install', description: 'Install composer dependencies')]
function composerInstall(): void
{
    run('docker compose exec app composer install');
}

function runCodeQualityTools(bool $fixMode = false): void
{
    run('docker run --rm -v "$(pwd):/workdir" davidanson/markdownlint-cli2 "docs/**/*.md"');
    run('docker compose exec app composer normalize'.($fixMode ? '' : ' --dry-run'));
    run('docker compose exec app bin/console doctrine:schema:validate');
    // Fails (exit 65) when a string used in a template or in code has no French translation.
    run('docker compose exec app bin/console debug:translation fr --only-missing');
    runCsFixer($fixMode);
    runRector($fixMode);
    runPhpStan();
}

function runTests(): void
{
    runPhpunitTestsWithCoverageCheck();
    runInfection();
}

function runPhpStan(): void
{
    run('docker compose exec app vendor/bin/phpstan analyze --memory-limit=500M');
}

function runCsFixer(bool $fixMode = false): void
{
    run('docker compose exec app vendor/bin/php-cs-fixer fix'.($fixMode ? '' : ' --dry-run --diff'));
}

function runRector(bool $fixMode = false): void
{
    run('docker compose exec app vendor/bin/rector process'.($fixMode ? '' : ' --dry-run'));
}

function seedContent(): void
{
    $contentDir = getenv('AC_CONTENT_DIR') ?: './var/ac-content';

    // Non-copyright placeholders: two cars, a single-layout track, a multi-layout track, two weathers.
    $placeholders = [
        'cars/test_car_a',
        'cars/test_car_b',
        'tracks/test_track_a',
        'tracks/test_track_b/test_layout_a/data',
        'tracks/test_track_b/test_layout_b/data',
        'weather/test_weather_clear',
        'weather/test_weather_rain',
    ];

    $paths = array_map(static fn (string $placeholder): string => escapeshellarg($contentDir.'/'.$placeholder), $placeholders);

    run('mkdir -p '.implode(' ', $paths));
    io()->success('Placeholder AC content seeded.');
}

function loadFixtures(bool $appendMode = false): void
{
    run('docker compose exec app bin/console foundry:load-fixtures'.($appendMode ? ' --append' : '').' --no-interaction');
}

/**
 * @param list<string> $extraArgs
 */
function runPhpunitTestsWithCoverageCheck(bool $withCoverage = true, array $extraArgs = []): void
{
    $command = 'docker compose exec app vendor/bin/phpunit';
    if ($withCoverage) {
        $command .= ' --coverage-text --only-summary-for-coverage-text';
    }

    $command .= extraArgsSuffix($extraArgs);

    $process = run($command);
    if ($withCoverage && !preg_match('/Lines:\s+100\.00%/', $process->getOutput())) {
        io()->error('PHPUnit: Line coverage is below 100%.');
        exit(1);
    }
}

/**
 * @param list<string> $extraArgs
 */
function runInfection(bool $diff = false, string $target = 'main', array $extraArgs = []): void
{
    $command = 'docker compose exec app php -d memory_limit=1G vendor/bin/infection';

    if ($diff) {
        $command .= sprintf(' --git-diff-lines --git-diff-base=origin/%s', $target);
    }

    $command .= extraArgsSuffix($extraArgs);

    run($command);
}

/**
 * Escapes forwarded CLI tokens so a filter value can never break out of the command string.
 *
 * @param list<string> $extraArgs
 */
function extraArgsSuffix(array $extraArgs): string
{
    if ([] === $extraArgs) {
        return '';
    }

    return ' '.implode(' ', array_map(escapeshellarg(...), $extraArgs));
}
