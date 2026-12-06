# Moving from the old interface to the new one

> Imported from the private design repository on 2026-12-06 and translated
> from French. Snapshot of the 2026-11-03 design work; GitHub issues are the
> source of truth for scope.

Notes for the day the current Pitlane interface (Symfony, in English,
described in `PRODUCT.md` §5) is replaced by the one from the prototype
(`prototype/`). Each entry says **what changes**, **what the back end must
provide or change**, and **what is still to be decided**.

Kept up to date: one section per prototype page, completed with each new page.
Decisions made during prototyping but absent from `PRODUCT.md` are marked
**[prototype addition]**.

Sources: [PRODUCT.md](PRODUCT.md), [DESIGN.md](DESIGN.md),
[EXPERIENCE.md](EXPERIENCE.md), `prototype/js/*.js`.

---

## 1. Cross-cutting changes

### 1.1 Routes

| Old | New | Note |
| --- | --- | --- |
| `/` (Dashboard) | `/` (Fleet view) | Filter, sort, search and open row in the URL: `?q=`, `?status=`, `?sort=`, `?open=`. |
| `/server/{id}` | `/servers/{id}` | Plural. Plan a 301 redirect from the old route (links shared on Discord). Tab in the URL: `?tab=drivers\|logs\|access\|config`. |
| `/server/new` | `/servers/new` | 301 redirect. |
| `/server/{id}/edit` | `/servers/{id}/edit` | 301 redirect. Section anchors `#identity` … `#options` (the cockpit uses `#track`). `?from=clone` on arrival after Clone. Success → `/servers/{id}?tab=config`. |
| — | `/servers/{id}/network` | New: network diagnostic (see page 06). Linked from the cockpit (zone D and the ⋮ menu), open to operators on their servers. |
| `/login` | `/login` | New parameters: `?next=` (return after sign-in), `?expired=1`, `?signed-out=1`, `?email=`, `?invited=1` (account activated), `?reset=1` (password changed). |
| — | `/setup` | New: first-run setup wizard. |
| `/users` | `/users` | The whole row leads to the user sheet; row actions move onto the sheet (page 08). |
| `/users/new` | `/users/new` | Invitation, no more password set by the admin (page 09). |
| `/users/{id}/edit` | `/users/{id}` | User sheet and edit merged. 301 redirect. |
| — | `/invite/{token}` | New: activation of the invited account (page 10). |
| — | `/reset-password`, `/reset-password/{token}` | New: request, then new password; the `/{token}` link is also created by an admin from the user sheet (page 11). |
| — | `/content/tracks`, `/content/cars` | New (page 12). The prototype uses `content.html?tab=tracks\|cars`. `/content/weather` (Sol, #25) is not done. |
| — | `/activity` | New: activity journal, owner/admin (page 13). Filters in the URL: `?server=`, `?actor=`, `?type=`, `?period=`. Linked from the cockpit ⋮ menu (`?server={id}`). |
| — | `/settings` | New, owner (page 14). Anchors `#general`, `#address`, `#email`, `#status-page`, `#health`, `#about`; targets: Docker banner → `#health`, user sheet → `#email`. |
| — | `/account` | New (page 15). Anchors `#profile`, `#language`, `#password`, `#api` (user menu → `#language`). |
| — | `/help` | New (page 16). Section anchors (`#network`, `#faq`…) and question anchors (`#cgnat`, `#docker`…), used by the network diagnostic, `/setup` and Settings. |
| — | `/status` | New: public page, can be disabled (404 when disabled), refreshed every 30 s (page 17). |
| — | error pages 403 · 404 · 500 · 503 · session expired | Symfony error templates; 500 and 503 as dependency-free static HTML (page 18). |

**In the application, routes, parameters and anchors are in English** (rule of
the `pitlane` repository: everything in it is in English). This document gives
them in their English form; the prototype uses French names. Mapping:

| Prototype | Application |
| --- | --- |
| `?onglet=pilotes\|logs\|acces\|config` | `?tab=drivers\|logs\|access\|config` |
| `?statut=`, `?tri=`, `?ouvert=` (fleet) | `?status=`, `?sort=`, `?open=` |
| `?serveur=`, `?personne=`, `?periode=24h\|7j\|30j` (journal) | `?server=`, `?actor=`, `?period=24h\|7d\|30d` |
| Edit `#identite` `#piste` `#voitures` `#acces` `#ports` `#session` `#meteo` `#piste-dynamique` `#planification` `#alertes` `#options` | `#identity` `#track` `#cars` `#access` `#ports` `#session` `#weather` `#dynamic-track` `#schedule` `#alerts` `#options` |
| Settings `#general` `#adresse` `#email` `#statut` `#sante` `#apropos` | `#general` `#address` `#email` `#status-page` `#health` `#about` |
| Account `#profil` `#langue` `#mot-de-passe` `#api` | `#profile` `#language` `#password` `#api` |
| Help `#reseau` `#faq` `#discord` `#api` `#licence`; questions `#pare-feu` `#hebergeur` `#box` `#cgnat` `#ip-publique` `#lobby` `#udp` `#redemarrage` `#contenu` `#perimetre` `#docker` `#mot-de-passe` | `#network` `#faq` `#discord` `#api` `#license`; `#firewall` `#hosting-provider` `#router` `#cgnat` `#public-ip` `#lobby` `#udp` `#restart` `#content` `#scope` `#docker` `#password` |
| `/login?out=1` | `/login?signed-out=1` |

The interface texts are written in English in the templates (the source
language of the translations); the prototype's French serves as the basis for
the French translation. UI copy quoted in this document is given in English.

### 1.2 Language and vocabulary

- The old UI is in English; the prototype is in **French**, designed to be
  multilingual (`PRODUCT.md` §8). Every string must go through the Symfony
  translation system: none is hard-coded in the templates.
- Assetto Corsa terms, slugs, ports and GUIDs are not translated.
- The user's language becomes an account property, with an instance default
  language (chosen in `/setup`, editable in Settings › General). Planned
  language selectors: login, `/setup`, invitation activation, Account, Status
  page.
- Account language is **nullable** (= instance language); it is changed in
  Account › Language **without** the current password (page 15).
- Dates and times are formatted according to the language (e.g. "stopped at
  21:42", "tomorrow 04:00").

Status mapping (`PRODUCT.md` §4.3):

| Back-end value | Label | Marker |
| --- | --- | --- |
| `running` | Running | solid green square |
| `stopped` | Stopped | square with solid outline |
| `not created` | Not created | square with dashed outline |
| `error` | Error | solid red square |
| `unknown` | Unknown | solid yellow square |

Port state mapping (`PRODUCT.md` §4.4), with one extra state:

| Value | Label |
| --- | --- |
| `accessible` | Accessible |
| `blocked` | Blocked |
| `unknown` | Unknown |
| `not probeable` (UDP) | Not probeable, neutral, never an error |
| **`untested`** **[prototype addition]** | Untested: server never started or stopped. The back end must tell "untested" apart from "unknown". |

### 1.3 Transitional statuses and timeouts

- New statuses, **UI side only**, while an action runs: "STARTING…",
  "STOPPING…", "RESTARTING…", with the steps shown in the cockpit (Creating
  the container → Starting → Running).
- After **30 s** without confirmation from Docker, the action turns into an
  error with an explicit message. The back end must either answer
  synchronously with a 30 s timeout, or expose the action state so the UI can
  poll it.
- Expected failure messages, to be produced by the back end with the cause:
  port in use (with the number), last error line of the container, Docker
  timeout.

### 1.4 Live refresh

- Fleet view, logs and stats: every **5 s** (unchanged), now with:
  - a **Pause / Resume** button and the indication "Updated N s ago";
  - on connection loss: data shown as **stale** ("read at HH:MM:SS") and a new
    attempt every 5 s, without emptying the screen.
- **Frozen order** of the fleet view while a row is hovered, focused, open or
  has an action in progress. Reordering waits for the next calm refresh, with
  a "Changed" marker.
- Back-end need: a lightweight JSON endpoint (server list with status,
  drivers, CPU, RAM, ports) rather than a full HTML reload. **Decided: JSON
  polling** every 5 s by a Stimulus controller (Mercure possible later).

### 1.5 Global banners

Stacked in this order, they push the page down and never cover anything:

1. **Impersonation** (replaces the plain "Exit impersonation" of the menu):
   "You are browsing as X" + EXIT IMPERSONATION. Started from an active
   account's user sheet (page 09), for an admin as well as for an operator.
2. **Docker unreachable**: statuses unknown, actions disabled with the
   reason, link to Settings › System health (owner) or "Notify the owner"
   (other roles). It disappears when a RE-TEST in System health finds Docker
   again. **To decide**: its "actions disabled" text is inaccurate on Content,
   Users, Account (pages that do not depend on Docker); short text depending
   on the page, or as is.
3. **Restart required** (cockpit): configuration changed on a running server.
   Back-end need: a `pendingRestart` flag per server, set when the edit is
   saved and cleared on restart (the old UI does not signal it, `PRODUCT.md`
   §5.4).
4. **Connection to Pitlane lost** (cockpit).

### 1.6 Roles and errors

- Rules of `PRODUCT.md` §4.1 unchanged. New: an operator who opens a reserved
  URL gets an **explained 403 page** ("Creating a server is reserved for
  owners and admins"), not a raw error.
- The operator view shows "Your N servers" and hides NEW SERVER.
- Exception already planned (#23): operators manage the GUID blacklist of
  their servers.
- Reserved pages and their explained 403, each within the page (bar and
  banners kept): Edit a server, Users, Content, Activity journal
  (owner/admin); Settings (owner only). While impersonating, the Activity
  journal and Settings say so ("exit impersonation…"). The same block exists
  as a standalone page (`error.html?code=403&cause=…`, page 18).
- Account is open to everyone; while impersonating it is **read-only**
  **[prototype addition]** (page 15). **Back end**: refuse account changes
  under an impersonation token.
- **Decided**: impersonation reserved to the owner (§4.1). Flow 4 of
  `EXPERIENCE.md` was corrected (Sacha is the owner).

### 1.7 Flash messages

- Same mechanism (success / error), now with an optional status square before
  the message and a Close button.
- Messages must be able to **survive a redirect** (deletion → fleet, creation
  → cockpit): Symfony session flash, as today.

### 1.8 New data to expose

| Data | Used by | Likely source |
| --- | --- | --- |
| Drivers on track (count + list: name, car, since when) | fleet, cockpit, `/status` | **decided**: `/INFO` and `/JSON\|` on the AC server's HTTP port |
| Connection history (joins / leaves) | Drivers tab (#27) | log parsing, to be stored in the database |
| "Drivers today" (counter) | fleet | same history, filtered by the user's scope |
| CPU % and RAM used / max | fleet, cockpit | Docker stats API; max RAM = container memory limit: **decided**, default value (e.g. 1 GB) adjustable per server; today no limit is set |
| "Running since", "stopped at" | fleet, cockpit | Docker inspect (`StartedAt`, `FinishedAt`) |
| Exit code + last error line | fleet, cockpit (zone D) | Docker inspect + logs |
| Repeated crashes ("3 times in 10 minutes") | cockpit | counter of Docker `die` events, to be stored |
| Next scheduled restart | fleet, cockpit (#22) | server cron |
| Detected public IP, machine private IP (router) | network diagnostic, `/setup` | external "what is my IP" service + host network interfaces |
| Last network diagnostic per server (time, failed step) | network diagnostic | to be stored in the database (see page 06) |
| 3-letter driver code (replaces avatars) | everywhere | derived from the name; to be defined for accounts (the prototype takes the first 3 letters of the email) |
| Structured server configuration (track and car ids, session type and duration, standard or Sol preset, cron, alert webhook and email, TCP no delay, public name) | edit page (07), cockpit › Config | Server entity |
| `pendingRestart` | cockpit (banner), edit page | set on save if a field written to the `.ini` files changes, cleared on (re)start |
| Whether the saved track or layout is still installed | edit page, cockpit zone D | scan of `AC_CONTENT_DIR` |
| Next restart computed from the cron | fleet, cockpit, edit page | cron + instance time zone |
| Invitation (email, role, servers, token, 7-day expiry, status `invited`/`active`, optional prefilled name) | users, `/invite/{token}` | new table; resend = new token, the old one invalidated; revocation |
| Reset token (user, 1 h expiry, used) | `/reset-password/{token}`, user sheet | new table, or `symfonycasts/reset-password-bundle` |
| User display name and `locale` (nullable) | Account, activation, activity journal | User entity |
| SMTP configured + send result | users, forgot password, alerts, Settings | instance settings |
| Free disk space of the content volume | Content (header, "disk full" error) | `disk_free_space` / `statvfs` |
| Size and import date per track / car | Content | table filled at import (size computed for content copied by hand) |
| Servers that use a track / car | Content ("Used by", deletion refusal) | server configs, **by folder** |
| Activity journal (date, type, actor, real actor if impersonating, server, frozen names, translatable message, detail, resulting status, success/failure) | `/activity` | new table, written by the controllers, the scheduler and crash detection; cursor-paginated endpoint |
| Crashes (exit code, last line, automatic restart by Docker) | activity journal, cockpit, alerts #28 | Docker `die` / `restart` events, to be stored |
| Instance settings (community name, default language, address, status page enabled, SMTP) | Settings, public status, invitations, emails | singleton entity; encrypted SMTP secret |
| Certificate state (domain, expiry), installed and latest published version, Docker version, `ac-server` image date | Settings | Caddy/FrankenPHP, GitHub releases (?), Docker |
| Public status DTO (`name`, `track`, `status`, `drivers`, `max`, `password` boolean, `join` = public host + HTTP port) | `/status` | public JSON endpoint, nothing else |
| 500 error identifier; health endpoint (503) | error pages | logs; lightweight route outside PHP if possible |

### 1.9 Design and front end

- `DESIGN.md` tokens transcribed in `prototype/css/tokens.css`: to be taken
  over as is (colors, typefaces, spacing, corners at 0).
- **Decided: Tailwind is kept** (ADR
  [css-framework.md](../decisions/css-framework.md)). The tokens go into
  `@theme`, the `components.css` components are rewritten as utilities
  (`@apply` for repeated components). The prototype CSS is a reference, not
  copied as is.
- Components in `prototype/css/components.css`: CSS base directly portable
  into the Twig templates. One section per page from page 02; page-specific
  rules are prefixed with the page's `<body>` class when the name is generic
  (`.page-account .who`, `.page-settings #lang-note`…).
- **Anchors to JS-rendered content** (`/help#cgnat`, `/account#language`,
  `/settings#health`, `/servers/{id}/edit#track`): open the section and focus
  it **after** loading. Otherwise, when arriving from another page, the
  browser's native jump to the anchor removes the focus (bug found while
  integrating Help and Account). With server-side Twig rendering the content
  already exists: only the targeted `<details>` must be opened and the focus
  placed.
- Shared JS modules: `js/server-form.js` (`PL.serverForm`, creation + edit),
  `js/health.js` (`PL.health`, `/setup` + Settings), `js/netdiag.js`
  (`PL.netdiag`, `/setup` + diagnostic + Help), `js/new-password.js`
  (invitation + forgot password). Back-end side: one FormType / validator per
  module rather than one copy per page.
- **Google Fonts** (Saira, Saira Condensed) are loaded from
  `fonts.googleapis.com` in the prototype: **self-hosted** in the app
  (`assets/fonts/`, `assets/styles/fonts.css`, #218) for privacy and to work
  without Internet.
- Icons: Material Symbols Sharp as an inline SVG sprite (`PL.ICONS` in
  `shell.js`): in the app, Symfony UX Icons with the SVGs committed under
  `assets/icons/` and the `PL.ICONS` names as aliases (#218).
- The prototype JS is vanilla with no build: it can be split into Stimulus
  controllers, or rewritten.
- **Motion** (`DESIGN.md` › Motion): `--ease-*` and `--dur-*` tokens in
  `tokens.css`, rules at the end of `components.css`, `PL.motion` helpers
  (`flip`, `wipe`, `step`, `out`, `close`/`open` for menus) in `shell.js`.
  Page entry (`enterPage`) and reveals (`watchReveals`: `hidden` attribute
  removed, `<details>` opened) run for all pages on `DOMContentLoaded`: with
  Turbo, re-run them on `turbo:load`. Pages compare against what they
  displayed on the previous render (`seen` in `servers.js`, `seenHead` in
  `cockpit.js`, `seenSteps` in `network.js`): only a real change animates.
  With Turbo or Live Components, keep the `data-id` attributes on rows so
  FLIP can find each server again. Transitions between pages:
  `@view-transition` (same origin required, so nothing under `file://`).
  `view-transition-name` must stay unique per page: only the open row carries
  it.

---

## 2. Page-by-page notes

### 01 — Fleet view (`/`)

Prototype: `prototype/index.html`, `js/servers.js`

Replaces the Dashboard (grid of cards sorted by name, 3 counters).

- **Card grid → "timing tower"**: one row per server with position, status
  square, name, track · layout, status, CPU gauge and slots (`drivers / max`).
- **Default sort: problems first** (error, unknown, running, stopped, not
  created), then by name. Other sorts: name, drivers.
- **Counters**: Total · Running · Stopped (includes "not created") · Error ·
  Drivers today. They are clickable as filters.
- **Filters** as chips (All, Running, Stopped, Error, Unknown) + **search**
  (name, slug, track, layout).
- **Expandable row** ("insert"): ports with state, CPU/RAM, next restart, or
  the cause of the error; actions.
- **Quick action on hover**: START / RELAUNCH depending on the status.
- **"N ports blocked" marker** on a running server, in red.
- **Confirmation** before STOP or RESTART when drivers are on track ("N
  drivers will be disconnected"). No confirmation otherwise.
- **Empty states**: owner/admin "No server yet" + CREATE YOUR FIRST SERVER;
  operator "No server is assigned to you"; empty filter + CLEAR FILTERS.
- **Loading**: row skeletons on first display.
- Ports are no longer displayed on each row (they move into the expanded
  row).

### 02 — Server cockpit (`/servers/{id}`)

Prototype: `prototype/server.html`, `js/cockpit.js`

Replaces the server detail (header, Configuration block, Port exposure, Logs).

- **Zones** A to H (`EXPERIENCE.md`), with, on mobile, the **action bar stuck
  to the bottom** (START / STOP / RESTART), always visible.
- **Zone D "cause and what to do"**, displayed only on error or blocked port:
  - error: exit code, time, last log line, **probable cause** and **what to
    do**. Prototype rules: `track … not found` → track uninstalled → EDIT THE
    TRACK; code 139 / segfault → restart; otherwise → read the logs. **The
    back end must provide the exit code and the last error line.** The
    diagnostic rules can live server-side.
  - repeated crashes: EDIT THE CONFIGURATION or VIEW THE LOGS becomes the
    primary action.
  - blocked port: "Drivers cannot join" → NETWORK DIAGNOSTIC.
- **Tabs** Drivers · Logs · Access · Config. Default tab **depends on the
  status**: Drivers if running, Logs otherwise.
- **Logs**: Pause / Resume, Copy, text filter, join / leave / error / exit
  coloring. "The server is not running" if stopped; "Logs unavailable" if
  Docker is unreachable.
- **Access (#23)**: **blacklist only** (decided: the official `acServer` only
  reads `blacklist.txt`), add GUID (17 digits, starts with `7656119`) +
  optional driver name + date added, Remove. Editable by operators.
- **Config**: read-only for everyone; EDIT THE CONFIGURATION for owner/admin
  (also in the ⋮ menu). The "Public name" shown is the one entered at
  creation or edit, otherwise the name.
- **⋮ menu** (owner/admin): Edit, Clone (#21), Network diagnostic, This
  server's activity journal (`/activity?server={id}`), Delete. Operator:
  Network diagnostic only.
  - Clone: creates `{slug}-copy` / `{Name}-Copy` with **the original's
    configuration** (except the public name, emptied so two servers are not
    announced under the same name), the same join password and a **new admin
    password** (decided), status not created, next free ports, then redirects
    to the clone's edit page (`?from=clone`) with the flash "Copy … created,
    not started yet." (see page 07).
  - Delete: confirmation that recalls the drivers on track, "irreversible",
    back to the fleet with a flash.

### 03 — New server wizard (`/servers/new`)

Prototype: `prototype/server-new.html`, `js/wizard.js`

Replaces the long 9-section form.

- **6 steps**: Identity → Track → Cars → Session & weather → Access & ports →
  Summary, with a stepper clickable to steps already seen and valid.
- **Grouping** compared with the 9 sections of the old form: Ports, Options
  (lobby, TCP no delay) and Max clients move into "Access & ports"; Session,
  Weather and Dynamic track move into "Session & weather".
- **Default values**: 24 slots, **PRIVATE** (not listed in the lobby), 20-lap
  race, suggested ports (free triplet starting from 9600 / 8081).
- **Slug** derived from the name, editable, frozen after creation; refuses
  reserved words and duplicates with a message naming the conflicting server.
- **Live port check** ("Free" / "Already used by X" + USE {next port}).
  **Back-end need: a port check endpoint** (conflict with another server,
  reserved port, TCP ≠ HTTP). A late conflict is possible at creation time
  (another admin took the port): the server must refuse it, and the UI sends
  back to step 5 with a message.
- **GENERATE** the admin password (16 characters, all classes, client side) +
  COPY; rules ticked live; "never shown again after creation".
- **Automatic draft** **[prototype addition]**: saved 2 s after the last
  input, **without the passwords**, resumed when opening NEW SERVER; leaving
  offers keep / delete. The prototype keeps it in `localStorage` (one draft
  per browser). **Decided**: the draft is kept browser-side.
- **Duplicate cars** are always allowed (displayed "×N").
- **Summary** with an EDIT per block, which returns to the summary after
  correction ("Back to: Summary").
- Created → redirect to the cockpit, status **not created**: no automatic
  start. The public name entered is saved.
- Tracks and cars offered: the installed ones (page 12); a track imported or
  deleted in Content appears or disappears here.
- Operator → explained 403 page.

### 04 — Login (`/login`)

Prototype: `prototype/login.html`, `js/login.js`

- Still no navigation bar. New: instance address displayed, language selector,
  version number.
- **Return after sign-in** via `?next=`: only internal pages are accepted (no
  open redirect). In Symfony: `_target_path` + target URL check.
- **Session expired** (`?expired=1`): "Your session expired, you will return to
  {SERVER}".
- **Signed out** (`?signed-out=1`): confirmation message.
- **Attempt throttling**: a warning from 3 failures, then a **60 s pause after
  5 failures** with a countdown. In Symfony: `login_throttling`
  (max_attempts 5, interval 1 minute), aligned with these values.
- "Stay signed in": **30 days**, with the shared-computer warning (remember_me
  lifetime 2592000).
- "Forgot password?" link → `/reset-password` (page 11).
- Notice after account activation (`?invited=1`) or password change
  (`?reset=1`), email prefilled.
- Caps Lock warning, show / hide password.
- Single error message "Incorrect email or password" (does not say which).

### 05 — First-run setup (`/setup`)

Prototype: `prototype/setup.html`, `js/setup.js`

Entirely new screen. **Replaces the `pitlane:create-owner` command.**

- **Access**: `/setup` is open only while no owner exists. Every other page
  redirects to `/setup` until setup is finished. Once finished, `/setup` shows
  "Pitlane is already set up" (or a 404).
- **Installation code** **[prototype addition, security]**: without it, the
  first visitor on the IP of a fresh VPS can create the owner account instead
  of the installer.
  - The install command prints the URL **with the code** in the terminal
    (`http://IP/setup?code=XXXX-XXXX`): the user who follows the link types
    nothing.
  - Otherwise they enter the code, which can be displayed again with
    `docker compose logs pitlane`.
  - Proposed format: 8 characters in 2 groups. **Back-end need**: generate the
    code at installation, verify it with attempt throttling, invalidate it
    once the owner is created.
- **Resume**: the wizard resumes at the last completed step. The prototype
  stores the state in `localStorage`, without the passwords. **Decided**: in
  production, the current step is stored **in the database** (resume from
  another browser).
- **Step 1 Welcome**: code + interface language. The language becomes the
  owner's language **and** the instance default language.
- **Step 2 Address**: domain or IP.
  - Domain: A record to create (domain → public IP) with COPY, then **DNS
    check** (points here / other IP / absent). **Back-end need**: DNS
    resolution + comparison with the detected public IP.
  - **The switch to HTTPS (Let's Encrypt via Caddy/FrankenPHP) happens at the
    end of the wizard**, not during it: the user stays on `http://IP` until
    the final screen. The IP then redirects to the domain.
  - Without a domain: warning that passwords travel in clear text; switch
    later in Settings › Address & HTTPS.
- **Step 3 Owner account**: email, password (rules of `PRODUCT.md` §4.2,
  ticked live), confirmation. **The account is created at this step** and the
  user is signed in; the following steps require being the owner. Going back
  shows the account read-only.
- **Step 4 Team** (optional): email + role (Admin / Operator), list with COPY
  THE LINK and cancel.
  - SMTP is not configured at this stage, so **no email is sent**: invitation
    link `{final address}/invite/{token}` to pass on yourself, **valid for 7
    days**.
  - Links use the **final** address (domain if verified).
  - Refuses one's own email and duplicates; blocks NEXT if an email is typed
    without being invited.
  - **Back-end need**: Invitation entity (email, role, token, expiry, status)
    and `/invite/{token}` route. Operators have no server assigned at this
    stage: they are assigned later.
- **Step 5 Health**: 4 checks, run automatically in sequence.
  1. **Docker** reachable (version + socket). **Blocking.**
  2. **AC image** present (`ac-server`, build date). Depends on Docker.
  3. **Game content**: mounted folder not empty ("43 tracks, 120 cars in …").
  4. **Port test**: Pitlane opens a temporary port and tests it **from the
     Internet** (TCP 9600, HTTP 8081; UDP not probeable). Depends on Docker.
     **Back-end/infra need**: an external probe service, **hosted by the
     project** (decided; it only tests the IP that calls it, can be disabled,
     URL configurable), plus private IP detection (machine behind a router).
  - Failure → **step-by-step guide** under the row, values already filled in,
    COPY + RE-TEST. Port cases, in order: machine firewall (`ufw` commands,
    firewalld variant) → hosting provider firewall (table of inbound rules) →
    still blocked (CGNAT, Help link). Separate case: router / NAT if a private
    IP is detected.
  - The range opened by the guides is **10 servers**: TCP/UDP 9600–9609, TCP
    8081–8090 **[prototype addition]**.
  - **Same engine** as the cockpit's network diagnostic and as Settings ›
    System health (`PRODUCT.md` §8): to be coded only once on the back end.
  - Only Docker blocks; the other failures give "Continue with N points to
    fix".
- **Step 6 Ready to roll**: summary (language, address and HTTPS, owner,
  invitations, health), CREATE YOUR FIRST SERVER → `/servers/new`, or "Later:
  go to the servers".
- **Shared engine, prototype side**: the checks (sequencing, texts, guides)
  live in `prototype/js/health.js` (`PL.health`), used by `setup.js` and by
  Settings › System health (page 14); the network cases stay in
  `prototype/js/netdiag.js` (`PL.netdiag`), also used by page 06 and Help.
  Setup passes them the 10-server range and the private IP; its texts and
  behavior are unchanged (except the help links, which now target
  `help.html#cgnat` and `#docker`).
- **Commands shown in the guides: to be replaced with the real ones.**
  Invented examples in the prototype: `castor ac:build --steam-user …`,
  `sudo systemctl enable --now docker`, path `/srv/assetto/content`, file
  `compose.yaml`.

### 06 — Network diagnostic (`/servers/{id}/network`)

Prototype: `prototype/server-network.html`, `js/network.js`, `js/netdiag.js`

Entirely new screen. The old UI only shows the Port exposure block (one state
per port, `PRODUCT.md` §5.3) without saying what to do.

- **Access**: owner, admin **and operator** on their assigned servers. Same
  403 / 404 as the cockpit. ‹ {SERVER} breadcrumb to the cockpit. Entry
  points: cockpit zone D (blocked port) and ⋮ menu (all roles).
- **Header**: name, status, **detected public IP** (or "Not found"), **machine
  private IP** if it is behind a router, and the 3 ports with their state. UDP
  always "Not probeable", with "this is not an error".
- **4 steps read top to bottom**, each with a state square (OK · Blocked ·
  Unknown · Untested):
  1. The server is listening (container running, ports published).
  2. Machine firewall.
  3. Upstream: **hosting provider firewall**, or **router forwarding** if a
     private IP is detected.
  4. Reachable from the Internet.
  - The first failing step opens its guide; the following ones stay
    "Untested". Public IP not found: steps 3 and 4 "Unknown", ports UNKNOWN.
  - **Back-end need**: the test from the Internet only says "reachable or
    not". To point at the blocking step, local checks are needed: port
    published by Docker, host firewall rules (ufw / firewalld / nftables),
    private IP on the interface. **To decide**: what Pitlane can really check
    from its container (rights on the host), and what remains a deduction
    ("machine OK, so it is upstream").
- **Guides with the server's ports** (not the 10-server range of setup), COPY
  on each command and each value (ports in the tables, machine IP):
  - VPS firewall: `ufw` + `firewalld` variant as a copyable command (with
    `--permanent` and `--reload`);
  - hosting provider: table of 3 inbound rules (TCP, UDP, HTTP, source
    0.0.0.0/0);
  - router / NAT: 3 forwardings to the private IP, same ports;
  - still blocked: CGNAT ("ask for a dedicated public IP") + Help & community
    link;
  - public IP not found: explanation + `curl -4 https://ifconfig.me`
    **[prototype addition, command to validate]**.
- **RE-TEST** (in the header and under the guide): "Checking…" step by step
  (~3.7 s in the prototype), then focus goes to the failing step or to the
  success message. Screen reader announcement at each step and at the result.
- **Success**: "Drivers can join", mention of the lobby (Public server: "will
  appear in the lobby"; Private: "joined by its address"), BACK TO THE
  COCKPIT. **The port state is saved on the server**: the cockpit's zone D and
  the fleet's "N ports blocked" marker disappear. **Back-end need**: the
  diagnostic writes the server's TCP/HTTP port state (same data as the
  periodic test).
- **Leaving during the check** (Flow 3): the check is recorded with its start
  time; on return, it resumes ("still running") or shows "Result … arrived
  while you were away". With no new action, the page shows the last result
  ("Tested at HH:MM:SS"); the first visit starts the test automatically.
  - **Back-end need**: the test runs **in the background** (Messenger), not in
    the HTTP request, and its result is stored per server. **Prototype gap**:
    the prototype only saves the port state when the diagnostic page is
    displayed; if you leave mid-test, the cockpit and the fleet keep the old
    state until you return to the page. In reality, the task writes the result
    as soon as it finishes.
- **Cannot test**:
  - server stopped / not created: "its ports only open while it is running" +
    START FROM THE COCKPIT (no start from this page);
  - server in error: RELAUNCH FROM THE COCKPIT;
  - status unknown: SEE THE COCKPIT;
  - Docker unreachable: usual Docker banner + all steps "Unknown", RE-TEST
    hidden;
  - connection to Pitlane lost: banner, RE-TEST disabled, last result shown.
- **Mobile**: header stacked, ports in a column, commands wrapped and COPY
  below; the guide's RE-TEST and the COPY buttons are 48 px high.
- **New port state displayed**: "Untested" for a stopped server, like
  `untested` (§1.2).

### 07 — Server edit page (`/servers/{id}/edit`)

Prototype: `prototype/server-edit.html`, `js/server-edit.js`, `js/server-form.js`

Replaces the current edit, which is the creation form reused (`PRODUCT.md`
§5.4).

- **One single form, 11 sections** in the IA's order: Identity · Track · Cars ·
  Access · Ports · Session · Weather · Dynamic track · Schedule · Alerts ·
  Options.
  - Each section has its **anchor**: `#identity`, `#track`, `#cars`,
    `#access`, `#ports`, `#session`, `#weather`, `#dynamic-track`,
    `#schedule`, `#alerts`, `#options`. The cockpit uses `#track` (zone D,
    track uninstalled).
  - **Section index [prototype addition]**: column stuck to the left on
    desktop, scrolling row on mobile. Each section is marked there "Modified"
    or "To fix". Opening an anchor scrolls to the section and focuses its
    title.
- **Access**: owner and admin. An operator gets an explained 403: on one of
  their servers, "Your role does not allow editing this server.", with what
  they can do from the server page and BACK TO THE SERVER (Flow 4); on a
  server not assigned to them, same 403 as the cockpit; unknown id: 404.
  Impersonating Noé behaves like the operator role.
- **Prefill** with the current configuration. **Back-end need**: expose the
  structured configuration (track and car ids, session type, weather preset,
  cron, alert targets), not only the labels.
- **Identity**: editable name, unique ("Already used by X"); characters
  `[ ] / \`, `..` and line breaks refused (name and public name); **slug
  frozen**, shown with a padlock: "Frozen since creation: the Docker
  container, the configuration files and this page's address depend on it.
  For another identifier, clone the server."; optional public name (empty =
  the name).
- **Track**: same list as creation. **If the current track or layout is no
  longer installed** (e.g. GT3-SPA-NIGHT, `Spa-Francorchamps · GP`): warning,
  error "Choose an installed track." shown right away, link to Content.
  **Back-end need**: know whether the saved track still exists in
  `AC_CONTENT_DIR`.
- **Cars**: same selector as creation, duplicates allowed.
- **Access**: **empty passwords = unchanged** (`PRODUCT.md` §4.2), never shown
  again; if a join password exists, checkbox "Remove the password: server open
  to everyone" **[prototype addition]** (otherwise the server could never be
  reopened); admin password: same live-ticked rules as creation, GENERATE,
  COPY; slots from 1 to 64.
  - **GUID blacklist (#23)**: only a summary (number of banned GUIDs) and
    MANAGE THE BLACKLIST to the cockpit's Access tab (`?tab=access`). No more
    mode to set (blacklist only).
- **Ports**: same live check as creation (`portBook`), with the **other
  servers'** ports as the only conflicts. "Current port" under an unchanged
  port, RESTORE CURRENT PORTS, firewall reminder and link to the network
  diagnostic. A changed port goes back to "untested".
- **Session**: a single type, like `PRODUCT.md`. If the configuration chains
  several sessions (LEAGUE-MONZA "Qualifying 15 min · Race 25 laps"), a note
  warns that saving will keep only one. **Decided**: several sessions later,
  in a separate issue (v0.2).
- **Weather (#25)**: Standard weather / Sol preset toggle, Sol presets taken
  from Content › Sol weather (dummies in the prototype), temperatures shared
  by both modes.
- **Schedule (#22)**: choice None · Every day · Every week (day + time) ·
  Advanced (cron); readable preview "Every day at 04:00 · `0 4 * * *` · next:
  tomorrow 04:00"; cron validated field by field ("Invalid "hour" field: 25.");
  switching to cron mode takes over the expression already chosen. The next
  restart (`nextRestart`) is recomputed in the cockpit's format. **Back-end
  need**: cron validation and description server-side, and time zone (the
  prototype says "Machine time").
- **Alerts (#28)**: Discord webhook (validated `https://discord.com/api/webhooks/…`)
  and email, both optional; **SEND A TEST** for each, with what is typed even
  before saving; if SMTP is not configured (`pitlane.settings.smtpConfigured`):
  warning under the email field, link to Settings › Email for the owner, test
  refused with a clear message. **Back-end need**: "send a test alert"
  endpoint per channel.
- **Options**: Private/Public visibility, TCP no delay.
- **Save**, in the bar stuck to the bottom: disabled while nothing has
  changed; the status announces "N sections modified · M fields to fix" or "·
  restart required"; on error, focus on the first field in error. Success:
  back to the cockpit's Config tab (`?tab=config`) with a flash adapted to the
  status: running "Restart the server to apply it" (or "Changes applied" if
  only immediate settings changed), error "Start it again…", stopped "at the
  next start", not created "at the first start".
- **Restart required**: saving on a **running** server sets
  `pendingRestart: true`. The cockpit then shows the banner "Configuration
  changed: restart the server to apply it." + RESTART, which `PL.applyAction`
  removes on restart. **[prototype addition]** the name, schedule and alerts
  are read by Pitlane, not by the `.ini` files: they apply immediately and do
  not set `pendingRestart`; a note at the top of the page explains this for a
  running server, and flags changes already pending. **Back-end need**:
  `pendingRestart` flag per server, set only if a field written to the `.ini`
  files changes (list to validate).
- **Leaving without saving**: CANCEL asks "Leave without saving?" (Keep
  editing / Leave without saving); the browser also asks for confirmation
  (`beforeunload`).
- **After Clone** (`?from=clone`): flash "Copy {NAME}-COPY created, not
  started yet." and note "Copy of LEAGUE-MONZA created, not started yet. It
  reuses the original's configuration and join password. Before starting it,
  check the name and the ports (Pitlane took the next free ones)." Under the
  note, the **new admin password** generated at cloning, with COPY, **shown
  only once** (the prototype sets `newAdminPending` on the clone and removes
  it on display). **Back-end need**: generate this password at cloning and
  only show it on the first arrival.
- **States**: loading (skeletons, SAVE disabled); Docker unreachable (usual
  banner, Unknown status, note "saving works… restart it when Docker is
  back"); connection lost (banner, save refused without losing the input);
  save failure (port taken in the meantime → back to the field with the
  conflict, or file write failure).
- **Mobile**: index as a scrolling row, bar fixed at the bottom, GENERATE and
  SEND A TEST buttons at 48 px.
- **Activity journal**: saving the edit is not yet written to the prototype's
  journal (only start / stop / restart are, via `PL.applyAction`). The back
  end must write it (type Configuration, list of the modified sections).
- **Shared code**: `js/server-form.js` (`PL.serverForm`) serves creation and
  edit: rules, ports, track/car selectors. Back-end side: a single FormType
  and a single validator for both.

### 08 — Users (`/users`)

Prototype: `prototype/users.html`, `js/users.js`

Replaces the Email · Role · server count · actions table (`PRODUCT.md` §5.6).

- **Access**: owner and admin. An operator (including the owner impersonating
  an operator) sees an **explained 403 page**: "Accounts are managed by owners
  and admins", with BACK TO THE SERVERS.
- **One row per account**, like the timing tower. The 3-letter code serves as
  the leading cell (**dashed** outline for an invitation), then name + email,
  role, servers ("2 servers", "No server", "All servers" for admin and owner),
  state (Active · "Invited · expires on 10 November at 16:55" · "Invitation
  expired"). YOU marker on one's own account.
- **The whole row is a link to the user sheet.** Row actions (Impersonate,
  Edit, Delete) move onto the user sheet **[prototype addition]**.
- **Order**: active accounts first (owner, admins, operators, then by name),
  invitations after **[prototype addition]**.
- **Header**: "N accounts · M invitations", and INVITE A USER (primary
  button).
- **States**: loading (skeletons); empty (owner alone): "Nobody else yet", with
  a text about admin and operator; connection lost: `role="alert"` banner.
  Docker has no effect on this page (only its common banner).
- **Mobile**: role, servers and state move under the email. The column header
  is hidden.

### 09 — Invite user (`/users/new`) and user sheet (`/users/{id}`)

Prototype: `prototype/user.html`, `js/user.js`

Replaces the `/users/new` and `/users/{id}/edit` forms (email + password +
role + servers).

- **Invitation instead of a password set by the admin** (EXPERIENCE Flow 4).
  - Fields: **email**, **role** (Admin / Operator, never Owner, operator by
    default **[prototype addition]**), **assigned servers** if operator.
  - Servers are a checkbox list with search (name, track, layout) and a "N of
    M selected" counter. Warning if none: "With no assigned server, … will
    not see any server". Possible from the invitation, whereas §5.6 only
    offers it on edit.
  - Errors under the field, focus on the field in error: empty email; invalid
    format; existing account → "Open their sheet"; already invited → "Open
    their sheet to resend the invitation".
- **Invitation**: token + `expiresAt` at **7 days**. Link displayed
  `{address}/invite/{token}`, the address coming from Settings.
  - SMTP configured: SEND THE INVITATION, flash "Invitation sent to …".
  - SMTP absent: CREATE THE INVITATION, a note points to Settings › Email
    (link for the owner only). The user sheet shows the **link to copy**, and
    focus is placed on COPY.
  - Email failed: the invitation is created anyway. Error flash "the email did
    not go out", and the copyable link is shown **[prototype addition]**.
- **User sheet**: code, name, email; role, state and You markers. Two columns:
  form on the left, actions on the right.
  - **Role + servers** editable, with "Unsaved changes" live. SAVE with no
    change shows "No changes to save".
  - **Operator → Admin asks for confirmation** ("will be able to create, edit
    and delete all servers…") **[prototype addition]**. When becoming admin,
    the assigned servers are cleared.
  - **Read-only**: the owner as seen by an admin ("only its holder can edit
    it"); one's own account: pointer to Account. You cannot change your own
    role nor delete yourself **[prototype addition]**.
  - **Pending invitation**: "Pending · expires on …", link to copy if no SMTP;
    RESEND THE INVITATION (SMTP) or CREATE A NEW LINK (no SMTP): new token, 7
    more days, the old link dies; REVOKE THE INVITATION, with confirmation.
    Expired invitation: the link is no longer shown, resending is suggested.
    On mobile, this block comes **before** the form.
  - **Active account**: **VIEW PITLANE AS …**, owner only (§5.7), for any
    active account (admin or operator): leads to the fleet view with the
    impersonation banner, and the scope follows the servers assigned on the
    sheet. If that account is deleted or no longer active, impersonation stops
    **[prototype addition]**; **RESET THE PASSWORD**: link valid for 1 h, sent
    by email or to copy, replaces the "Reset password" of §5.6 **[prototype
    addition]**; **DELETE THE ACCOUNT**, irreversible confirmation; "its
    servers stay in place, its actions stay in the activity journal".
- **Failures** (connection lost, server error): error flash that says what was
  **not** done. The input stays, focus returns to the button.
- **404**: "This account no longer exists" (deleted or invitation revoked).
- **Accessibility**: save status, server counter and copy announced in
  `aria-live`. After a redirect, the flash message is kept (`flashNext`).
- **Back-end needs**: Invitation entity (email, role, servers, token, expiry,
  status), with resend (new token, the old one invalidated) and revocation;
  password reset token valid for 1 h, creatable by an admin; know whether SMTP
  is configured, and the send error; name and 3-letter code of an invited
  account: the prototype derives them from the email (`noe@…` → "Noe", `NOE`),
  to be decided.
- **To decide**: route of the reset link (`/reset-password/{token}` shown);
  copyable link also when SMTP works (the prototype only shows it on a send
  failure); editing the role and servers of an invitation not yet accepted
  (yes in the prototype).

### 10 — Activate my account (`/invite/{token}`)

Prototype: `prototype/invite.html`, `js/invite.js`, `js/new-password.js`

Entirely new screen. Today, accounts are created with a password set by the
owner or an admin (`PRODUCT.md` §5.6).

- **Public page** without the app bar, same frame as Login. Header: community
  name · instance address (`pitlane.settings`). The prototype reads `?token=`
  instead of `/invite/{token}`.
- **States**, tested in this order:
  - **link without a token**: "Incomplete invitation link";
  - **unknown**: "Unknown invitation link". Same message for an unknown, badly
    copied or cancelled invitation;
  - **already activated** (`status = active`, takes priority over expired):
    SIGN IN (email prefilled) + FORGOT PASSWORD;
  - **expired** (`expiresAt` passed): "This link has expired", reminder of the
    7-day validity, expiry date, and "ask the person who invited you; they
    resend it from Users" (EXPERIENCE.md › Flow 4);
  - **valid**: the form.
  - The expired, unknown and incomplete states offer GO TO SIGN-IN.
- **Set by the invitation, read-only**: email, role (tag + one-line
  description), servers assigned for an operator ("None yet" otherwise), expiry
  date. Note: "The email and role are set by the person who invited you."
- **Fields**:
  - **Name \*** **[prototype addition]**: `PRODUCT.md` has no name field.
    Prefilled if the invitation has one, 50 characters max, "Shown to other
    members and in the activity journal".
  - **Interface language** (Flow 4): 8 languages, instance language by
    default.
  - **Password \*** and **Confirm \***: `PRODUCT.md` §4.2 rules ticked live.
    The eye button shows or hides both fields. The screen reader only hears
    the rules whose state changes.
- **Password managers**: hidden `username` field containing the email.
- **Submit**: "Activating…". Errors "Pitlane is not responding…" or "The
  account could not be activated… your input is kept", then focus on the
  button. If the link expired or was used in the meantime (other tab), the
  matching dead end replaces the form and its title takes the focus.
- **Success**: account active, then redirect to `/login?invited=1&email=…`.
  Login shows "Account activated. Sign in with your new password.", email
  prefilled. **Prototype gap**: the chosen name and language are not saved
  (only the status becomes active), and the demo login only accepts the
  accounts of `PL.USERS`.
- **`<meta name="referrer" content="no-referrer">`** **[prototype addition]**:
  the token never leaves in the Referer header.
- **Back-end needs**: activation endpoint (valid token, status `invited`, not
  expired; password hash, name, locale; status `active`; token invalidated);
  CSRF; long random token, throttling of wrong-token attempts; suggested
  journal event "X activated their account".
- **To decide**: after activation, automatic sign-in (Flow 4: Noé "lands on
  the fleet view") or going through login (current prototype); what to do if
  the visitor is already signed in with another account; how the 3-letter code
  is derived from the chosen name.

### 11 — Forgot password (`/reset-password`)

Prototype: `prototype/reset-password.html`, `js/reset-password.js`, `js/new-password.js`

Entirely new screen (linked from login: "Forgot password?").

- **Without SMTP** (`smtpConfigured = false`): no form, no email can be sent.
  - Admin or operator: ask the owner or an admin, who creates a 1-hour link
    from Users and passes it on.
  - Owner: nobody else can change their password; it is done on the machine
    running Pitlane, with the steps in Help. **The command is to be
    decided**: `PRODUCT.md` defines none.
  - Note: "the owner configures sending in Settings › Email".
- **Step 1, with SMTP**: email (format checked) → SEND THE LINK → "Check your
  email".
  - **Same message whether the account exists or not**: "If an account exists
    for X…". A link is only created for an **active** account.
  - Link valid **1 hour**, single use **[prototype addition, aligned with
    Users]**.
  - RESEND available after **60 s** **[prototype addition]**: countdown on a
    button that stays focusable; the resend is announced to the screen reader.
  - CHANGE ADDRESS (email prefilled).
- **Step 2, the link from the email** (`/reset-password/{token}`, `?token=` in
  the prototype):
  - **valid**: account email + "valid until …", new password + confirmation
    (same component and same rules as the invitation);
  - **expired**: "your current password has not changed" + REQUEST A NEW LINK;
  - **already used**: SIGN IN + REQUEST A NEW LINK;
  - **unknown**: REQUEST A NEW LINK.
- **Success**: **all the account's reset links** become invalid **[prototype
  addition]**, then redirect to `/login?reset=1&email=…` ("Password changed.
  Sign in with the new one."). A link created from a user's sheet (page 09)
  does open this step.
- **Back-end needs**: reset token per user with expiry, used flag and
  invalidation of the others (`symfonycasts/reset-password-bundle` to look
  at); request throttling by IP and email; sending via Messenger, so the
  response time does not betray the account's existence; CSRF.
- **To decide**: sign out the other sessions after a reset; request for an
  account still `invited` (resend the invitation, or nothing); owner's
  fallback command without SMTP.

### 12 — Content (`/content`)

Prototype: `prototype/content.html`, `js/content.js`

Entirely new screen (#24). The old UI just reads the content present in
`AC_CONTENT_DIR` (`PRODUCT.md` §2).

- **Access**: owner and admin. CONTENT link hidden for operators (already in
  the bar). Direct URL as operator, or owner while impersonating: **explained
  403 page**: "Content is reserved for owners and admins. The account Noé is
  an operator: they start, stop and restart their servers, but do not install
  or delete tracks or cars", + BACK TO THE SERVERS.
- **Header**: CONTENT, counters "N tracks · N cars · X GB free on disk", and
  IMPORT A .ZIP (primary action). **[prototype addition]** free disk space
  displayed. **Back-end need**: free space of the `AC_CONTENT_DIR` volume.
- **Tabs Tracks · Cars** with counts, ← → / Home / End arrows. Tab in the URL:
  `?tab=tracks|cars`, to be ported to `/content/tracks` and `/content/cars`
  (IA).
- **Search** on name and folder, with the screen reader announcement "N tracks
  of M". If nothing matches: message + CLEAR THE SEARCH.
- **List** sorted by name, one row per item: name and folder name; layouts
  (tracks, "Single layout" if there are none) or class (cars); **size** and
  **date added** formatted in French (`Intl`); **"Used by"**: links to each
  server's cockpit; Delete button.
  - Content copied by hand onto the disk shows "Copied to disk" instead of the
    date **[prototype addition]**. **Back-end need**: record the upload date,
    and tell "imported by Pitlane" apart from "present on disk".
  - Mobile: layouts, size and date hidden; the size moves under the name
    ("folder · size"); 48 px Delete button.
- **Deletion**:
  - **Item used by at least one server**: "Cannot delete" modal, with the list
    of servers (status square, link to the cockpit's Config tab) and what to
    do ("Choose another track for this server, or delete it, then try
    again"). UNDERSTOOD button; focus returns to the Delete button.
  - **Item not used**: confirmation "The folder tracks/x (size) will be erased
    from the disk. No server uses it. This action is irreversible." Success:
    flash "Track X was deleted (N MB freed)", focus on the next row. Failure:
    error flash "folder locked or missing write permissions. Nothing was
    erased."
  - **Back-end need**: the "used by" refusal is rechecked server-side at
    deletion time (a server may have been created in the meantime), and the
    response returns the list of servers.
- **.zip import (modal)**:
  - **Inputs**: CHOOSE A FILE; drag and drop onto the modal's zone; **dropping
    a file anywhere on the page**, which opens the modal **[prototype
    addition]**.
  - **Type detected automatically** (track or car) from the archive's content.
    **A pack of several cars goes through at once.**
  - **Steps shown**: Upload → Verification → Extraction, with a gauge
    (`role=progressbar`, "140 MB of 412 MB · 34%") and screen reader
    announcement at each step.
  - **Cancellation**: CANCEL THE IMPORT during upload and verification;
    disabled during extraction ("it can no longer be cancelled"). Escape is
    ignored while the import runs **[prototype addition]**.
  - **Checks before upload (browser)**: not a .zip → "This file is not a
    .zip"; more than **2 GB** → "Archive too large" (**decided**: 2 GB by
    default, adjustable by environment variable).
  - **Errors after upload** (focus on the message, "Nothing was installed"):
    corrupted archive; neither track nor car recognized (prototype criterion:
    `ui/ui_track.json` / `ui/ui_car.json`, **to validate**); **dangerous
    paths** (`../`, symbolic links: zip slip) **[prototype addition,
    security]**; disk full (decompressed size compared with free space);
    upload interrupted by a connection loss → RETRY THE UPLOAD.
  - **Duplicate** (same folder already installed): "Already installed" modal
    listing the items concerned. If a server uses them: "the new version will
    apply at this server's next start". Choice CANCEL THE IMPORT or REPLACE
    **[prototype addition: replace rather than refuse]**. The existing name and
    layouts are kept.
  - **Success**: list of what was installed (folder · size), "offered right
    now in New server". Then SEE IN THE LIST (switches to the right tab, NEW
    marker, focus on the row, flash) or IMPORT ANOTHER .ZIP.
  - **Back-end need**: chunked or streamed upload with progress; archive
    verification (integrity, paths, structure) **before** any write;
    extraction into a temporary folder then atomic move into
    `AC_CONTENT_DIR/tracks|cars`; reading `ui_track.json` / `ui_car.json` for
    the name, layouts and class; size limit server-side (and PHP / proxy);
    probably background processing (Messenger) for big packs.
- **States**: loading (skeletons, "Reading /srv/assetto/content…"); **empty per
  tab** ("No car installed. Without a car, no server can start." + manual copy
  path + IMPORT); **unreadable folder** (explanation, RETRY "Still unreadable
  at HH:MM:SS", System health link for the owner, "notify the owner" for the
  admin; import disabled); **connection lost** (banner, list possibly stale,
  import and deletion disabled with the reason); **Docker unreachable** (usual
  banner only; page usable, the content is read from disk).
- **Prototype gap**: a server "uses" an item when its **display name** matches
  (`track` = name, `config.cars` = names). **The back end matches on the
  folder** (`ks_nordschleife`), not on the name.
- Path `/srv/assetto/content`: invented (taken from `setup.js`), to be
  replaced with the real value of `AC_CONTENT_DIR`.

### 13 — Activity journal (`/activity`)

Prototype: `prototype/activity.html`, `js/activity.js`

Entirely new screen (IA "★ JOURNAL [O/A]": who did what · crashes · scheduled
restarts; Flow 4 step 5). The old UI has no history.

- **Access**: owner and admin. An operator, or the owner browsing as Noé, gets
  an **explained 403**: "The activity journal is reserved for owners and
  admins." with their role and BACK TO THE SERVERS. While impersonating, the
  page adds "exit impersonation to return to the journal". The bar's JOURNAL
  link is already hidden for the operator (`PL.can('activity')`).
- **List**: newest to oldest, grouped by day ("Today · Tuesday 3 November",
  "Yesterday · …", then the date; the year only appears if it differs).
  - Each row: time in the position cell, status square, the person's 3-letter
    code ("—" if automatic), sentence, type on the right.
  - The sentence reuses those of Flow 4: "Noé restarted TOUGE-AKINA.", "Noé
    added 76561198… to TOUGE-AKINA's blacklist.".
  - **[prototype addition]** The square only appears for an event that changes
    the server's status, and gives the status **after** the event: start →
    green, stop → outline, crash → red, Docker unreachable or failed scheduled
    restart → yellow. No square for configuration, access, content or users
    (Flag Rule).
- **Types** **[prototype addition]**: Start / stop; Crash, including "Docker
  restarted X automatically"; Scheduled restart (#22); Configuration: create,
  edit with the list of sections, delete; Blacklist (#23); Content (#24);
  Users: invitation, activation, assignment, role change, impersonation;
  System: Docker unreachable from HH:MM to HH:MM.
- **Journaled failures** **[prototype addition]**: a refused action ("Noé
  could not restart DRIFT-EBISU" + cause) or a failed scheduled restart
  carries the FAILED marker.
- **Crashes**: exit code + last error line, with VIEW THE LOGS to
  `/servers/{id}?tab=logs`.
- **Links**: the server name leads to the cockpit if it still exists.
  Otherwise the name stays as text with the DELETED marker, and the server
  remains filterable ("X (deleted)").
- **Impersonation** **[prototype addition]**: an action done as another
  account is displayed "Sacha (as Noé) restarted …"; the impersonation session
  itself is journaled ("browsed as Noé for 6 min").
- **Filters in the URL**, like the fleet view: `?server=<slug>`,
  `?actor=<lowercase code>|auto`, `?type=…`, `?period=24h|7d|30d` (absent =
  All).
  - An unknown value falls back to "All". The URL is updated by
    `replaceState`. CLEAR FILTERS only appears if a filter is active.
  - The Person options come from `pitlane.users` (active accounts) and from the
    actors present in the journal, plus "Pitlane (automatic)".
- **Pagination**: 20 entries, then LOAD 20 MORE with "N entries shown of M",
  down to "All entries are shown (M)". Focus goes to the first loaded entry,
  and the total is announced. A filter change goes back to 20.
- **New entries** **[prototype addition]**: they do not arrive under the
  reader's eyes. A bar "N new entries · SHOW" announces them (aria-live); on
  click, they are inserted and focus goes to the first. If the filters hide it,
  a flash says so.
- **States**: loading (skeletons, filters disabled); empty journal ("Nothing
  in the journal yet" + SEE THE SERVERS); filters with no result ("No entry for
  these filters" + CLEAR FILTERS); loading error (RETRY, then focus on the
  first filter); LOAD MORE failure (flash + message under the button, focus
  kept); **Docker unreachable** (usual banner + System entry "Docker is no
  longer responding. Crashes are not detected while it does not respond.",
  journal viewable); **connection lost** (banner, list frozen, filters and
  LOAD MORE disabled).
- **Mobile**: filters on 2 columns; person code hidden; type under the
  sentence; long names wrapped; LOAD MORE full width, 48 px.
- **Prototype gap**: only start / stop / restart actions done in the fleet or
  the cockpit are added to the journal (`PL.logActivity`, called by
  `PL.applyAction`). Edit, GUID list, users, content and impersonation are only
  written in the dummy entries.
- **Back-end needs**: an **ActivityEntry entity** (date, type, nullable actor,
  real actor if impersonating, nullable server, **server and actor name frozen
  at the time of the event**, translatable message with parameters, detail,
  resulting status, success/failure); written on every UI/API action
  (start/stop/restart, server CRUD, GUID, content, users, impersonation);
  written by the scheduler (#22) and by crash detection (Docker `die` events,
  the same as #28); **server-side** paginated endpoint, by cursor, with the 4
  filters (the prototype filters client-side).
- **To decide**: retention period and purge (90 days?); does an admin see the
  owner's impersonations? (yes in the prototype); which successful scheduled
  restarts to journal; a per-server journal in the cockpit for operators;
  journaling sign-ins; polling or push for the "new entries" bar.

### 14 — Settings (`/settings`)

Prototype: `prototype/settings.html`, `js/settings.js`, `js/health.js`

Entirely new screen. The old UI has no global settings: `PRODUCT.md` §6 #29
announces a "global Settings page" for the owner.

- **Access**: owner only (`PL.can('settings')`). Admin and operator get an
  **explained 403 page**: "Settings are reserved for the owner", with the
  owner's name. The owner impersonating Noé gets a 403 specific to that case:
  "You are browsing as Noé… exit impersonation". The bar's SETTINGS link is
  hidden for the other roles.
- **Structure**: a single page with anchored sections, with a table of
  contents on the left (scrolling strip on mobile). Each entry of the table of
  contents shows a short state: community name, "IP · no HTTPS", "Not
  configured", "Enabled", "1 point to fix", version.
  - Anchors: `#general`, `#address`, `#email`, `#status-page`, `#health`,
    `#about`. A deep link (e.g. the Docker banner to `settings.html#health`)
    scrolls to the section and focuses it.
- **Save per section** **[prototype addition]**: each section has its own SAVE
  button, as a secondary button (a single primary per view). While typing:
  "Unsaved changes". After: "Saved at HH:MM:SS" + flash. Failure: error flash,
  the input stays, focus returns to the button.
- **General** (`#general`): community name (required, 60 characters at most)
  and default language (8 languages, as in `/setup`). The name serves as the
  status page title and in the emails; the language is used for invitees and
  `/status` visitors.
  - **Back-end need**: instance settings entity (singleton) with
    `communityName`, `defaultLang`, `statusEnabled`, `address`, the SMTP config
    and a "SMTP configured" flag.
  - **Community logo** (planned by the IA of `EXPERIENCE.md`): **not done**, to
    be decided (upload, size, use on `/status`).
- **Address & HTTPS** (`#address`): current address, HTTPS state, "passwords in
  clear text" warning while on the IP.
  - Same path as `/setup` step 2: domain field, A record to create with COPY,
    VERIFY THE DOMAIN (points here / other IP / absent).
  - Once the DNS is right: SWITCH TO HTTPS ON {domain}, after a confirmation
    that announces the redirect from the old address and the sign-in again.
  - Let's Encrypt failure: in-place message ("port 80 is not responding…
    Pitlane stays on …") + flash.
  - Success: the address becomes `https://{domain}`; invitation links and the
    status page use it. CHANGE DOMAIN restarts the same path.
  - **Back-end/infra need**: DNS resolution compared with the public IP,
    certificate request (Caddy/FrankenPHP) triggered from the UI with a
    readable error return, redirect of the IP and of the old domain.
  - **To decide**: going back from the domain to the IP (not planned), renewal
    date shown (fixed in the prototype).
- **Email (SMTP)** (`#email`): server, port, encryption (STARTTLS / SSL/TLS /
  None; the default port follows the choice), username, password, sender
  address.
  - Password: never shown again; **empty = keep the current one** once
    configured (§4.2). Required if a username is entered for the first time.
  - SEND A TEST EMAIL **[prototype addition]**: goes to the owner's email
    **with the values typed, without saving them**. Results: sent / credentials
    refused (535) / server unreachable.
  - REMOVE THE CONFIGURATION, with confirmation.
  - Without SMTP, a note explains: invitations by copied link, no forgot
    password, crash alerts on Discord only.
  - **Back-end need**: encrypted storage of the SMTP password (or `MAILER_DSN`
    in the database) and a test endpoint that returns the SMTP server's error.
- **Status page** (`#status-page`, #29): checkbox "Enable the public status
  page", address `{address}/status` with COPY, displayed title with a link to
  General, list of the **public servers** (lobby = Public) or "No public
  server yet". SEE THE STATUS PAGE in a new tab, if enabled.
- **System health** (`#health`): **the 4 checks of `/setup` step 5, same
  engine** (`js/health.js`).
  - Run automatically on arrival, then RE-TEST ALL or RE-TEST per row. "Checked
    at HH:MM:SS · N points to fix". After a RE-TEST, focus goes to the row.
  - Docker unreachable (banner): the Docker check fails, image and ports stay
    "Untested". If it comes back at the RE-TEST, **the banner disappears** with
    the flash "Docker is responding again".
  - Texts specific to Settings: "restart Pitlane with `docker compose up -d`"
    instead of "rerun the installation"; "Server statuses and actions come back
    as soon as Docker responds"; "still blocked" case pointing to each server's
    network diagnostic (⋮ menu).
  - **Back-end need**: the same services as `/setup` (page 05), exposed outside
    the wizard.
  - **To decide**: checks on every visit or cached result; a periodic check
    that would feed the banner.
- **About** (`#about`): version (v1.4.0, as on login), Docker version (or "Not
  responding"), AC image date, address, AGPL-3.0 license, Help & community and
  Discord links.
  - **Updates [prototype addition]**: "Checked today at 04:00, automatically" +
    CHECK. If a version is available: SSH command to copy
    `cd /opt/pitlane && docker compose pull && docker compose up -d`
    (**command and path invented, to be replaced**). The prototype claims "the
    game servers keep running" during the update: **to verify**.
  - **Back-end need**: version source (GitHub releases?), daily check.
- **States**: loading (hatched skeletons + "Loading settings…" announced);
  connection lost (banner; save, test and verify fail with a flash and the
  input stays; RE-TEST ALL disabled with the reason); failing actions (flash
  "the database is not responding"); Docker unreachable (see Health).

### 15 — Account (`/account`)

Prototype: `prototype/account.html`, `js/account.js`

Replaces Account settings (`PRODUCT.md` §5.8: email, and current + new +
confirmation password).

- **One page, 4 sections with anchors**: `#profile`, `#language`, `#password`,
  `#api`. A numbered index on the left becomes a grid of links on mobile. The
  user menu points to `account.html` and `account.html#language`. On arriving
  at an anchor, the page scrolls to the section and focus goes to its title.
- **Open to all roles** (§4.1 "Edit own account").
- **Profile**
  - Driver code, name, role and a sentence on what the role allows, read-only
    **[prototype addition]**.
  - Operator: list of their assigned servers, with links to their cockpit, or
    "No server is assigned to you… ask an admin". Owner/admin: "Access to all
    servers". **[prototype addition]**, to answer §8 "an operator must
    understand why they only see some servers".
- **Email**: changing it requires the **current password** (§4.2).
  - Errors: format, address identical to the current one, address already
    taken by another account, current password missing or incorrect.
  - **Back-end need**: uniqueness check and verification of the current
    password.
- **Language** **[prototype addition for the form]**
  - List: "The instance's (French)" then 8 languages, the same as `/setup`.
    SAVE THE LANGUAGE button; no password asked.
  - By default, the account follows the instance's `defaultLang`. The help
    points to Settings › General for the owner, "chosen by the owner" for
    others.
  - **Back-end need**: nullable `locale` field on User (null = instance
    language); the request locale is resolved from User, otherwise from the
    instance setting.
- **Password**: current, new and confirmation.
  - Rules §4.2 ticked live, with the same list and the same texts as `/setup`.
    A single Show button for the new password and its confirmation.
  - Refused if the new one is identical to the current one **[prototype
    addition]**.
  - Incorrect current password: the field is emptied and takes focus, with
    "The new one was not saved".
  - A hidden username field (`autocomplete="username"`) is present for
    password managers.
- **API token (#30)**: section present but **inactive**, with the marker
  "Planned · v0.3 · #30".
  - It describes what the token will do: list/detail, start/stop/restart,
    logs, stats, same rights; for an operator, "on your assigned servers
    only". It also says it will be possible to generate, copy and revoke it
    here, and that a doc will be published.
  - No button, no fake token.
- **Action feedback**: a message (success / error, `role=status` or `alert`,
  Close button) **under the relevant form**, not at the top of the page: the
  page is long **[prototype addition]**.
  - On failure, the input is kept. Connection lost: banner + "nothing was
    saved, try again".
- **Impersonation** **[prototype addition, to decide]**: `PRODUCT.md` says
  nothing. The prototype shows the impersonated account (Noé) as they see it,
  but **read-only**: forms disabled, and a note "only Noé can do this, with
  their current password; to manage this account, exit impersonation then go
  through Users". Reason: the owner does not know Noé's current password.
  **Back end**: refuse these changes when the token is an impersonation token
  (`IS_IMPERSONATOR`).
- **States**: loading (hatched sections, `aria-busy`), Docker unreachable
  (usual banner, page usable), connection lost, action failure.
- **To decide**
  - Changing email: immediate application (prototype) or confirmation by a
    link sent to the new address (requires SMTP)?
  - After a password change: sign out the other sessions and the "stay signed
    in"?
  - Throttle attempts on the current password?
  - Are the name and driver code editable by the user? They are read-only in
    the prototype (see the open question on driver codes).

### 16 — Help & community (`/help`)

Prototype: `prototype/help.html`, `js/help.js`

Entirely new screen (`EXPERIENCE.md` › HELP). It is the target of the bar's
"Help" link, of the network diagnostic's "Help & community · network guides and
Discord" links and of `/setup`'s "still blocked" case. Open to all roles.

- **5 sections with anchors**: `#network`, `#faq`, `#discord`, `#api`,
  `#license`. Each guide and each question has its own anchor and opens when
  you arrive at it: `#firewall`, `#hosting-provider`, `#router`, `#cgnat`,
  `#public-ip`, `#lobby`, `#udp`, `#restart`, `#content`, `#scope`, `#docker`,
  `#password`.
- **Network guides**
  - The 3 ports explained, then "the fastest: a server's Network diagnostic (⋮
    menu)", with CHOOSE A SERVER TO DIAGNOSE (sends to the fleet).
  - The guides reuse **the same engine** `PL.netdiag.guide()` as `/setup` and
    the network diagnostic, on the default range of the first 10 servers
    (TCP/UDP 9600–9609, TCP 8081–8090), with COPY: machine firewall (ufw +
    firewalld), hosting provider firewall, still blocked (CGNAT, pointer to
    Discord), public IP not found.
  - The **router/NAT** case is written separately: the engine's guide assumes a
    detected private IP, here it is not known.
  - Operator: note "if you have no access to the machine, pass the guide to
    the owner" **[prototype addition]**.
- **Common questions** (7) **[prototype addition for the choice]**: server
  missing from the lobby, UDP "Not probeable", "Restart required", adding
  content (mounted folder today, .zip planned #24), "I only see some servers",
  all statuses "Unknown", changing password or language. Some answers depend on
  the role (System health for the owner, "notify the owner" otherwise).
- **Discord**: `https://discord.gg/vNaVuc96YH` (`PRODUCT.md` #20), new tab
  announced to the screen reader. Posting advice: version, hosting type,
  diagnostic result, never post a password **[prototype addition]**.
- **API doc**: "Planned · v0.3 · #30", link to Account › API token. No link to
  `/api/doc` as long as it does not exist.
- **License**: AGPL-3.0 (decided, `LICENSE` file of the repository), link to
  the source code `github.com/pitlane-studios/pitlane` (the AGPL requires
  offering the source to network users), version `v1.4.0` (the login's value).
- **To decide**: GitHub repository URL (no source link in the prototype, URL
  unknown); should the help guides follow the instance's real port range?

### 17 — Public status page (`/status`)

Prototype: `prototype/status.html`, `js/status.js`

Entirely new screen (#29, `PRODUCT.md` §7 no. 15).

- **Access**: public, no account. No app bar, no Docker banner, no admin
  control.
- **Showcase header**: community name (`settings.communityName`) large, "Server
  status". Two counters: "Running N/M"; "Drivers on track".
- **Servers listed**: only the **public** ones (lobby = Public), one server per
  tower row: position, name, track · layout; **Password required / Open to
  everyone** (never the password); status and number of drivers on track;
  **address `host:HTTP port`** with COPY; **free slots as a Display figure**,
  "Full" at 0.
- **Order** **[prototype addition]**: playable first (running, unknown, out of
  service, stopped), then by name.
- **Visitor vocabulary** **[prototype addition]**: `error` → "Out of service";
  `notcreated` → "Stopped", without "not created".
- **What never leaves** **[prototype addition, security]**: slug, internal IP,
  passwords, CPU/RAM, driver names, Pitlane version. The complete public DTO is
  `publicServers()` in `status.js`: `name`, `track`, `status`, `drivers`,
  `max`, `password` (boolean), `join`. **Back-end need**: a public JSON endpoint
  that returns exactly these fields.
- **Automatic refresh every 30 s** (`PRODUCT.md` §8), with "Updated N s ago".
  Focus stays on the COPY button after a refresh.
- **COPY**: "Copied" for 2 s + screen reader announcement; on failure "Copy
  impossible", the address is selected and announced.
- **Help**: "look for the server in the lobby, or add its address in Content
  Manager (Online tab)". **To validate**: Content Manager does expect the HTTP
  port.
- **States**: loading (skeleton rows); empty ("No public server yet"); Docker
  unreachable (neutral notice "status temporarily unavailable", with no word on
  Docker; statuses "Unknown", slots and counters "—"); connection lost (notice,
  data marked stale "read at HH:MM:SS", new attempt every 10 s **[prototype
  addition]**, green counter turned off).
- **Page disabled** (`statusEnabled` false): **neutral 404** "This page is not
  published", without the community name or any data, with "Do you administer
  this instance? Sign in…" (`login.html?next=settings.html`). **To decide**:
  neutral 404 or explicit "disabled" page.
- **Footer**: "Powered by Pitlane", language selector (`PRODUCT.md` §8;
  translation planned, the prototype stays in French), "Sign in" link
  **[prototype addition]**.
- **Mobile**: name, track and status stacked, slots in Headline on the right,
  address and COPY (48 px) below.

### 18 — Error pages (403, 404, 500, 503, session expired)

Prototype: `prototype/error.html`, `js/error.js`

New screen (`PRODUCT.md` §7 no. 18, `EXPERIENCE.md` › IA "Errors"). Parameters:
`?code=403|404|500|503|session&cause=…&next=…`. `next` is filtered as on
`/login`: internal pages only, no open redirect.

- **403 and 404 in the app**: bar and banners, same block as the cockpit's
  403/404 (tag "Error N", title, explanation, BACK TO THE SERVERS). The 403
  says who is signed in ("Noé · Operator") and whom to ask: an admin or the
  owner, or the owner alone for settings. Causes **[prototype addition]**:
  `create`, `edit`, `users`, `content`, `activity`, `settings`.
- **500, 503 and session expired: standalone card**, without the bar or any
  dependency on `shell.js`. If `shell.js` is missing or crashes, 403/404 also
  fall back to the card. If all the JS fails, `error.html` contains a static
  fallback text. **Back-end/infra need**: 500 and 503 served as **static HTML
  with inline CSS**, with no mandatory JS or Google Fonts; the 503 is served by
  Caddy/FrankenPHP when PHP does not respond; the 500 is a minimal Twig
  template without the bar.
- **500**: "An unexpected error occurred" and **error reference** **[prototype
  addition]**; collapsible block "Do you administer this instance?" with
  `docker compose logs pitlane`; RETRY (to `next`), BACK TO THE SERVERS.
  **Back-end need**: an error identifier written to the logs and displayed.
- **503 "Pitlane is starting"**: new attempt every **10 s**. **503 "under
  maintenance"**: every **30 s** **[prototype addition]**. Common: "The game
  servers are not affected" (**to verify**: true if the containers do not
  depend on the app); RETRY NOW keeps focus during "Checking…"; on return
  "Pitlane is ready" then redirect to `next`. **Back-end need**: a health
  endpoint polled by the page.
- **Session expired** (Flow 2): explains that the action in progress was not
  done; SIGN IN AGAIN → `login.html?expired=1&next=…`. With a server in
  `next`, it names it ("you will return to DRIFT-EBISU"). **To decide**: keep
  this page for rejected actions and refreshes, or always redirect directly to
  `/login?expired=1`.
- **Accessibility**: focus on the title on load; 503 results announced in
  `aria-live polite`, not the countdown. Mobile: full-width 48 px buttons.

---

## 3. Not to port (prototype tooling)

- The **"Prototype states"** panel and its selectors (role, Docker, network,
  data, setup scenarios).
- The `localStorage` / `sessionStorage` stores that stand in for a database:
  `pitlane.proto`, `pitlane.servers`, `pitlane.draft`, `pitlane.setup`,
  `pitlane.netdiag` (last diagnostics), GUID access, login attempt throttling.
- The dummy data of `js/data.js` (servers, drivers, logs, track/car catalogs)
  and the demo password `Paddock-2026!`.
- Simulated results (delays, "fails then succeeds at RE-TEST", fixed
  installation code `4F7K-92QM`, IPs `203.0.113.7` and `192.168.1.42`). The
  network scenarios of `PL.netdiag` (a fixed list of results per case): only
  the steps, cases and guides are to be ported.
- The end of `/setup` that empties the server list (`servers=[]`): simulation
  of a fresh installation.
- Stores of pages 07–18: `pitlane.users`, `pitlane.settings` (and
  `smtp.hasPass`), `pitlane.account`, `pitlane.content`, `pitlane.activity`,
  `pitlane.invite`, `pitlane.reset`, as well as `server.form` in
  `pitlane.servers` (and the reverse reading of the `config` labels, "Race · 20
  laps").
- Panel keys: `usersSmtp`, `resetSmtp`, `contentUpload`, `contentData`,
  `journal`, `setDns`, `setCert`, `setSmtp`, `setUpdate`, `healthDocker`,
  `healthImage`, `healthContent`, `healthPorts`, `statusPage`, `errorRetry`;
  the `noshell=1` parameter (simulates a broken `shell.js`); "Reset everything"
  which empties all `pitlane.*` keys.
- Panel buttons: "Simulate the state of Flow N", "Add demo accounts",
  "Simulate invitation acceptance", "Open the link received by email",
  "Simulate a crash", "Fill in the current password", dummy import files
  (`rt_suzuka.zip`, `spa.zip`, `suzuka.rar`, 3.4 GB `.zip`).
- Dummy data: demo tokens `demo-valide`, `demo-expire`, `demo-utilise`; journal
  entries pinned to a 3 November; Sol presets, alert webhook and email;
  "Club-Sprint" as a competing server; sizes, dates, "GT2" pack and 80 GB disk
  of the content; simulated Settings results (DNS 198.51.100.20, SMTP error
  535, v1.5.0, "checked at 04:00", renewal on 01/02/2027); random 500 error
  reference.
- Simulated delays (700 ms to save or verify, 900 ms for an alert test, the
  503 attempts) and the reset to `docker: 'ok'` when Docker comes back in
  System health.
- Invented commands and paths: `cd /opt/pitlane && docker compose pull &&
  docker compose up -d`, `/srv/assetto/content`.

---

## 4. Open questions

Questions settled on 3 November 2026 (detail and effect on the issues: see the
GitHub issues and the ADRs in [`../decisions/`](../decisions/)): AGPL-3.0
license; refresh by JSON polling; port probe hosted by the project; drivers on
track via `/INFO` and `/JSON|`, history from the logs; GUID blacklist only;
default and adjustable RAM limit; Tailwind kept; impersonation owner only;
`/setup` in the database and server draft in the browser; adjustable 2 GB
archives; clone with the join password copied and the admin password
regenerated; several sessions later. They are removed from the list below.

- Network diagnostic: which steps can Pitlane check locally from its container
  (host firewall, private IP)? Test started automatically on every visit, or
  only on RE-TEST? Validity duration of a displayed result?
- 3-letter driver codes for accounts: derivation rule, or editable field?
- Invitation link when SMTP is configured: automatic send and copyable link,
  or only one of the two? (the prototype only shows the link on a send failure)
- Server edit: which fields apply without a restart? Cron time zone? Email
  alert saveable without SMTP?
- Users: can an admin change their own role? Display name of an invited
  account: entered by the invitee, or by the admin? Role and servers editable
  on a pending invitation (yes in the prototype)?
- Activation: automatic sign-in (Flow 4) or going through login (prototype)?
  Invitation opened while signed in with another account? Forgot password for
  an account still invited?
- Owner's password without SMTP: which fallback command on the machine?
- After a password change or reset: close the other sessions and the "stay
  signed in"? Throttle attempts on the current password? Confirm an email
  change by a link?
- Content: duplicate: replace (prototype) or refuse? Background import,
  closable modal? Delete Kunos content copied by hand? Date displayed for
  content "copied to disk"?
- Activity journal: retention period? Does an admin see the owner's
  impersonations? Which successful scheduled restarts to journal? Per-server
  journal for operators? Account sign-ins? Update by polling or push?
- Settings: community logo? Return from the domain to the IP? Update from the
  UI, or over SSH only? Periodic health check and alerts to the owner?
- Public status: disabled = neutral 404 or explicit page? Address displayed:
  HTTP port (Content Manager) or TCP? JOIN button via Content Manager?
  Language: the browser's or `defaultLang`?
- Errors: "session expired" page for rejected actions and refreshes, or direct
  redirect to `/login?expired=1`? Frequency of the 503 attempts?
- Help: should the guides follow the instance's real port range?
