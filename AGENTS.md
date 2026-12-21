# AGENTS.md

Guidance for working in this repository. Path-specific conventions live under `.claude/rules/`; treat both as authoritative and revise them in the same change that makes them stale — documentation must never describe a layout the code no longer has.

## What Pitlane Is

Pitlane is a Symfony web application for running and administering **Assetto Corsa dedicated servers**. Each game server is a Docker container built from `ac-server/Dockerfile`; Pitlane drives them through the Docker daemon (mounted `/var/run/docker.sock`) and presents a Twig UI to create, start, stop, and configure them.

`ac-server/Dockerfile` fetches only the dedicated-server binary (via SteamCMD, see `docs/decisions/steamcmd-ac-server-build.md`) — it never bakes in base game content. Tracks/cars/weather require Assetto Corsa ownership separately from the server binary and are supplied at container runtime from an operator-managed host directory (`AC_CONTENT_DIR`), which `DockerService` mounts read-only at `/ac-server/content` (bind source `AC_CONTENT_HOST_DIR`); see `castor content:seed` below and `AcContentServiceInterface`. Neither SteamCMD nor `acServer` runs under Docker Desktop on Apple Silicon, so arm64 hosts and CI swap in the placeholder `ac-server/stub/acServer` through the `ac-server-files` build context.

Dependency versions are whatever `composer.json` declares — read it there rather than trusting numbers copied into docs.

## Stack

- **PHP** `>=8.4`, **Symfony 8**
- **PostgreSQL 16** with **Doctrine ORM**
- **Twig** views plus Symfony UX (Turbo, Stimulus) and AssetMapper for assets
- **Symfony Translation**: English source strings with a French catalogue; every new or rebuilt screen goes through the translator (`.claude/rules/translations.md`)
- **Symfony Security** for authentication (form login, remember me)
- Server orchestration over the **Docker Engine API** via the mounted socket
- **Castor** as the task runner (`castor.php`)

## Everyday Commands

Task automation goes through Castor:

- `castor setup` — first-run bootstrap (build images, start services, install Composer dependencies, build assets, seed placeholder content, load fixtures)
- `castor up` / `castor down` — start / tear down the dev stack
- `castor build` — rebuild the Docker images from scratch; the game-server image needs `STEAM_USER`/`STEAM_PASSWORD` (an account owning Assetto Corsa) and falls back to the placeholder `acServer` on arm64 or without them
- `castor tailwind` — watch and rebuild the Tailwind CSS during development
- `castor fixtures` — reset the database and load dev fixtures (see `.claude/rules/fixtures.md`); `castor fixtures:append` loads without resetting
- `castor content:seed` — fill `AC_CONTENT_DIR` with non-copyright placeholder AC content (cars, tracks, weather) for local dev
- `castor lint` — static checks only: markdownlint on `docs/`, `composer normalize`, `doctrine:schema:validate`, the missing French translation check, CS Fixer, Rector, PHPStan (max)
- `castor lint:fix` — same, auto-fixing `composer normalize`, CS Fixer and Rector (PHPStan stays read-only)
- `castor test` — PHPUnit with the coverage gate, then Infection
- `castor check` — every CI gate: `lint`, then `test`
- `castor phpstan` / `castor cs` / `castor rector` — run one tool on its own (each has a `:fix` variant where fixing applies)
- `castor phpunit` — full test run with the 100% coverage gate; `castor phpunit:no-coverage` skips the gate
- `castor infection` — mutation testing; `castor infection:diff` limits it to lines changed against `main`
- Pass extra arguments to PHPUnit or Infection after `--`, e.g. `castor phpunit -- --filter SomeTest`; a filtered `phpunit` run drops the coverage gate, since a partial run can't reach 100%
- To run only the tests for files touched in a change, pass their paths directly: `castor phpunit -- path`
- `bin/console ux:icons:import material-symbols:<name>-outline-sharp` —
  add a design icon to `assets/icons/`, then alias it; see
  `config/packages/ux_icons.yaml`
- `bin/console <cmd>` — Symfony console

## Layout

- `src/Command/` — console commands, one job per class
- `src/Controller/` — HTTP entry points, kept thin (see `.claude/rules/controllers.md`)
- `src/Entity/` — Doctrine entities
- `src/Enum/` — backed enums (roles, statuses)
- `src/Factory/` — Foundry factories for the entities (see `.claude/rules/fixtures.md`)
- `src/Repository/` — Doctrine repositories, behind interfaces
- `src/Security/` — authenticators, voters, hashers
- `src/Story/` — Foundry stories composing the dev fixtures
- `src/Twig/Components/` — `#[AsTwigComponent]` classes for the Twig components that need logic (navigation, banners)
- `templates/` — Twig views, laid out to follow the controllers; `base.html.twig` is the app shell, `layout/minimal.html.twig` the frame for pages without it, `components/` the Twig components (anonymous when they hold no logic)
- `migrations/` — Doctrine migrations
- `tests/` — PHPUnit tests, one-to-one with `src/`, plus guard folders (`tests/Icons/`, `tests/Layout/`) for config and templates
- `ac-server/` — Dockerfile for the managed game-server image, plus `stub/` (placeholder `acServer`)
- `docs/design/` — product brief, Timing Tower design system, UX flows, wireframes and per-page migration notes; read the matching section before building or changing a screen

## Commits

Follow [Conventional Commits](https://www.conventionalcommits.org/): `<type>(scope): <subject>`. Types in use: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `build`, `ci`, `perf`. Typical scopes are `entity`, `security`, `deps`, `config`, `ci`. Flag breaking changes with `feat!:` and a `BREAKING CHANGE:` footer. Keep the issue reference (`Closes #6`) in the body, not the subject.

## CI Gates

Merging requires both jobs green:

- **Lint** — CS Fixer, Rector, PHPStan at max, `doctrine:schema:validate`, and no missing French translation (`debug:translation fr --only-missing`, see `.claude/rules/translations.md`).
- **Tests** — PHPUnit with 100% line coverage and Infection at 100% MSI.

## How to Work Here

- **Decide out loud.** Name your assumptions and the tradeoffs before writing code; when a request reads more than one way, raise it instead of guessing.
- **Keep it small.** Ship the least code that solves the problem — no speculative hooks, no abstraction for something used once.
- **Stay in scope.** Change only what the task needs and match the surrounding style. Point out unrelated dead code rather than removing it; only drop symbols your own edit orphaned.
- **Work to a checkable goal.** Break multi-step work into steps each with a way to confirm it. Don't run the linters or test suite yourself — hand back the exact commands for the maintainer to run.
