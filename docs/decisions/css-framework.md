# CSS framework

- Status: Accepted (amended 2026-11-03, see "Update: new interface")
- Date: 2026-08-01
- Issue: [#12](https://github.com/pitlane-studios/pitlane/issues/12)

## Context

Pitlane needs a CSS framework for its Twig UI: a dark-themed,
dashboard-style admin interface to create, start, stop, and configure
Assetto Corsa dedicated servers.

Constraints that shaped the decision:

- The asset pipeline is **Symfony AssetMapper** with an importmap. There
  is no Node.js toolchain, and we do not want to add one.
- Interactivity already runs on **Symfony UX** (Turbo, Stimulus), so a
  framework's bundled JavaScript is largely redundant.
- The UI should carry a **custom visual identity**, not a generic
  off-the-shelf look.

Evaluated candidates: Bootstrap 5, Tailwind CSS, Bulma, Pico CSS.

## Decision

Use **Tailwind CSS**, integrated through the
[`symfonycasts/tailwind-bundle`](https://symfony.com/bundles/TailwindBundle/current/index.html).

The bundle downloads the standalone Tailwind binary, so no Node.js build
step is introduced. It plugs into AssetMapper: `assets/styles/app.css`
imports `tailwindcss`, and the compiled output is served through the
existing `importmap('app')` in `base.html.twig`.

Tailwind v4 is configured from CSS (no `tailwind.config.js`): the design
tokens live in `app.css` under `@theme`. The UI has a single dark theme,
with no `dark` variant (see "Update: new interface").

Developer and bootstrap ergonomics:

- `castor tailwind` runs `tailwind:build --watch` for live rebuilds.
- `castor setup` runs a one-shot `tailwind:build` during first-run
  bootstrap so a fresh clone has compiled CSS.

## Consequences

Positive:

- No Node.js toolchain; the standalone binary fits AssetMapper.
- Utility-first styling supports a bespoke visual identity, with a dark
  theme built from our own design tokens rather than a generic default.
- The production build purges unused classes, keeping the bundle small.
- No overlap with Symfony UX, which keeps owning interactivity.

Negative / trade-offs:

- Tailwind ships **no pre-built components**. Tables, cards, navigation,
  and modals are built by hand; interactive widgets rely on Stimulus.
  This is upfront work before the first finished screen.
- A production asset build must run `tailwind:build --minify` before
  `asset-map:compile`. No such prod pipeline exists yet, so this is a
  follow-up once one is added.

## Update: new interface (2026-11-03)

The new interface ("Timing Tower") was designed and prototyped outside
this repository (pitlane-ui: `DESIGN.md`, a static prototype written in
plain CSS with `tokens.css` and `components.css`). The question was
whether to port that CSS as is and drop Tailwind, or keep Tailwind.

**Decision: keep Tailwind.** This record stays valid.

- The design tokens (colours, Saira type scale, spacing, square corners,
  motion durations and easings, timing-tower grid) move into Tailwind's
  `@theme` in `assets/styles/app.css`. They are the single source of
  truth.
- Page layouts are written with utilities in the Twig templates. Only
  components repeated on three or more pages go through `@apply` in
  `@layer components`; those are transcribed from the prototype's
  `components.css` with its class names. The rest of the prototype CSS
  is a reference, not copied.
- The design has a single dark theme: no `dark` variant and no
  `class="dark"` on `<html>`.
- Fonts are self-hosted (no Google Fonts) and icons are committed SVGs
  rendered inline by Symfony UX Icons (#218), never fetched at runtime.

Consequences: no second styling system to maintain and no Node toolchain,
but every prototype component has to be translated into utilities; the
token names follow the prototype's `tokens.css` (the `DESIGN.md` tokens)
so design and code stay comparable.

Rejected: porting `tokens.css` and `components.css` without Tailwind
(no translation work, but it reverses this record and the existing
templates), and running both side by side (two systems to keep in sync).

### Tokens in `@theme` (#217)

- `app.css` resets Tailwind's default colours, radii and breakpoints and
  declares only the Timing Tower ones: seven colours, every `rounded-*`
  at 0, one breakpoint at 900px (`desktop:` / `max-desktop:`).
- The type scale is `text-<role>` (size, line-height, weight, tracking);
  condensed roles add `font-condensed uppercase`.
- The spacing steps (4, 8, 12, 16, 24, 48px) are Tailwind's 4px
  multiplier (`p-1` … `p-12`), not named keys: a `--spacing-sm` would
  override `max-w-sm`. Component sizes keep their `tokens.css` name
  under the spacing prefix (`--spacing-row-height` gives `h-row-height`,
  `--spacing-col-track` gives `w-col-track`); the tower grid is
  `grid-cols-tower`.
- The repeated components are the status square, button, timing tower
  and row, panel, tag, chip, field and flash (`.sq`, `.btn--primary`,
  `.icon-btn`, `.row .c-pos`, ...).
- Tailwind's default type, weight and shadow scales stay for now: the
  existing templates still use them, along with the dropped palette and
  `sm:`/`lg:` breakpoints, until each screen moves to the new interface
  (#222 to #229).

## Alternatives considered

- **Bootstrap 5** — mature, native `data-bs-theme="dark"`, rich
  component set that would deliver a dashboard fast. Rejected because its
  look is hard to make distinctive and its bundled JavaScript overlaps
  with Symfony UX.
- **Bulma** — lightweight, no JavaScript, flexbox-based with v1 dark
  support. Rejected because interactive components (dropdowns, modals)
  would need hand-written JavaScript, duplicating what Stimulus and
  Bootstrap already provide.
- **Pico CSS** — minimal, semantic, built-in dark mode. Rejected as too
  minimal for a dense admin dashboard; it offers too few components.
