# Pitlane — Product Brief

> Imported from the private design repository on 2026-12-06 and translated
> from French. Snapshot of the 2026-11-03 design work; GitHub issues are the
> source of truth for scope.
>
> Reference document for designing the look and the mockups of Pitlane's new
> interface. It describes the product as it exists today (code of
> `pitlane-studios/pitlane`, `main` branch, November 2026) and everything
> planned in the still-open GitHub issues, as well as the directions that came
> out of the brainstorming session of 3 November 2026 (kept in the private
> design repo, not imported).

---

## 1. The idea in one sentence

**Pitlane lets you launch and manage _Assetto Corsa_ servers with no technical
knowledge — from a single server among friends to a whole network.** It is an
open-source, self-hosted web admin panel: you create, configure, launch and
monitor your servers from the browser, each one running in its own isolated
Docker container.

GitHub description: \_"Pitlane is an open-source infrastructure tool for Assetto
Corsa server hosters. Spin up isolated Docker containers for each server,
manage configs, monitor live logs and check port exposure — all from a single
dashboard."\*

### The problem

Hosting an Assetto Corsa (AC) server today means:

- hand-editing cryptic `server_cfg.ini` and `entry_list.ini` files;
- launching the `acServer` binary from the command line, one process per
  server, on ports that must not overlap;
- guessing why players can't see the server (closed port? router/NAT?
  firewall?);
- connecting over SSH to read the logs or restart after a crash;
- sharing the machine's root access with anyone who needs to be able to
  restart a server.

### The Pitlane answer

- A **guided form** replaces `.ini` editing: Pitlane generates the
  configuration.
- **One Docker container per server**: isolated, restarted automatically, easy
  to create/destroy.
- **One-click controls**: start, stop, restart.
- **Built-in network diagnostic**: Pitlane itself tests whether the ports are
  reachable from the Internet.
- **Live logs** in the browser.
- **Multi-user accounts with roles**: you can hand a server over to an
  "operator" without giving them the keys to the whole machine.

### Who it is for

Pitlane covers the whole range, from one server to a fleet. The common need:
**manage your servers easily, without knowing how to administer a machine**.

- **Groups of friends** who just want to race cleanly among themselves,
  without strangers, "rammers" and the car mixes of public servers. 1 server,
  no technical skill required.
- **Public server creators** who want to offer their own track + car combos to
  a community.
- **Large networks** : several staff members per server, live
  data, moderation, scaling up.
- **Race organizers / leagues** who prepare servers (track, cars, weather)
  before an event.
- **Trusted members** to whom restarting or moderating a server is delegated.

**Key differentiator: roles and multi-user — "share the controls, not the
root".** No more creating system users on the machine just so that several
people can manage the servers.

Typical profile: from the complete beginner with no technical background to the
enthusiast running 2 to 20 servers (and more for a network), who wants to see
at a glance "what is running, what is broken".

---

## 2. How it works (overview)

```text
                    ┌──────────────────────────────┐
  Browser     ───▶  │  Pitlane (Symfony web app)   │
  (admin UI)        │  + PostgreSQL                │
                    └──────────────┬───────────────┘
                                   │ Docker Engine API (socket)
               ┌───────────────────┼───────────────────┐
               ▼                   ▼                   ▼
      ┌────────────────┐  ┌────────────────┐  ┌────────────────┐
      │ AC container   │  │ AC container   │  │ AC container   │
      │ "gt3-spa"      │  │ "drift-ebisu"  │  │ "league-monza" │
      │ TCP/UDP 9600   │  │ TCP/UDP 9601   │  │ ...            │
      │ HTTP 8081      │  │ HTTP 8082      │  │                │
      └────────────────┘  └────────────────┘  └────────────────┘
               ▲                   ▲                   ▲
               └──── Assetto Corsa players (Internet) ─┘
```

1. **The user creates a server** in the UI (name, track, cars, passwords,
   ports, session, weather…).
2. Pitlane **stores the config in the database** and **generates** the
   `server_cfg.ini` + `entry_list.ini` files in a folder dedicated to the
   server.
3. On **start**, Pitlane creates/launches a Docker container from the
   `ac-server` image (the official AC dedicated-server binary, downloaded via
   SteamCMD), mounts the config read-only and publishes the 3 ports.
4. The server appears (or not, depending on the "lobby" option) in the public
   AC server list; players connect to it with the game.
5. Pitlane **queries Docker** for each container's status, fetches the
   **logs**, and **tests the ports** from the machine's public IP.

### Game content (tracks, cars, weather)

The tracks, cars and weather presets installed on the machine (the
`AC_CONTENT_DIR` folder) are **read by Pitlane** and offered in the form as
searchable lists. Only content that is actually installed can be chosen.
(Content upload from the UI is planned — see §6.)

### The 3 ports of a server

Each AC server needs **3 ports** that are unique on the machine:

| Port     | Role                                | Testable from outside?                                       |
| -------- | ----------------------------------- | ------------------------------------------------------------ |
| **TCP**  | player connection                   | Yes                                                          |
| **UDP**  | real-time race data                 | **No** (connectionless UDP — shown neutral, not as an error) |
| **HTTP** | server info for the lobby (`/INFO`) | Yes                                                          |

Pitlane **automatically suggests** the next free triplet (starting at 9600),
**refuses conflicts** with another server, and **blocks reserved ports** (22,
25, 80, 443, 3306, 5432, 6379, 8000, 8080…). TCP and HTTP must be distinct.

---

## 3. Concepts and vocabulary

| Term                         | Meaning                                                                                                                                                                                      |
| ---------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Server**                   | An AC server managed by Pitlane = one config in the database + one Docker container.                                                                                                         |
| **Name** (internal)          | Name inside Pitlane, used to derive the **container slug** (the container's technical identifier, e.g. `gt3-spa`). Unique, non-empty, no reserved word (`postgres`, `pitlane`, `app`, `db`). |
| **Server name** (public)     | Name shown to players in the game lobby.                                                                                                                                                     |
| **Track / Layout**           | Track and layout (e.g. `ks_nordschleife` / `endurance`). The layout is optional.                                                                                                             |
| **Cars**                     | List of allowed cars. The same car can appear several times (= several slots of that car). At least 1.                                                                                       |
| **Slots / Max clients**      | Maximum number of players (1 to 64).                                                                                                                                                         |
| **Join password**            | Password to join; empty = open server.                                                                                                                                                       |
| **Admin password**           | In-game admin password. Mandatory, strong, different from the join password. Never shown again.                                                                                              |
| **Session**                  | Type (Practice / Qualify / Race) + duration in **minutes** or in **laps**.                                                                                                                   |
| **Weather**                  | Graphic weather preset + air temperature (0–40 °C) + track temperature (0–55 °C).                                                                                                            |
| **Dynamic track**            | Rubber builds up during the session; starting grip 0–100 %.                                                                                                                                  |
| **Register to lobby**        | **Public** server (listed in the official AC lobby) or **private** (not listed).                                                                                                             |
| **TCP no delay**             | Network option: lower latency, more traffic.                                                                                                                                                 |
| **Container status**         | The server's Docker state (see §4.3).                                                                                                                                                        |
| **Owner / Admin / Operator** | The 3 user roles (see §4.1).                                                                                                                                                                 |
| **Impersonation**            | The owner can "step into the shoes" of another account to check what it sees.                                                                                                                |

---

## 4. Cross-cutting rules (to reflect in the design)

### 4.1 Roles and permissions

| Action                        |    Owner    |        Admin        |            Operator             |
| ----------------------------- | :---------: | :-----------------: | :-----------------------------: |
| View the dashboard            | all servers |     all servers     | **only their assigned servers** |
| View a server's detail + logs |     ✅      |         ✅          |          ✅ (assigned)          |
| Start / Stop / Restart        |     ✅      |         ✅          |          ✅ (assigned)          |
| Create a server               |     ✅      |         ✅          |               ❌                |
| Edit a server's config        |     ✅      |         ✅          |         ❌ (read-only)          |
| Delete a server               |     ✅      |         ✅          |               ❌                |
| List / create users           |     ✅      |         ✅          |               ❌                |
| Edit / delete a user          |  ✅ (all)   | ✅ except the owner |               ❌                |
| Impersonate a user            |     ✅      |         ❌          |               ❌                |
| Edit their own account        |     ✅      |         ✅          |               ✅                |

- **A single owner**, created in the first-run setup wizard (see §5.9) — it
  replaces the `pitlane:create-owner` command. The owner role is never offered
  in forms.
- Unauthorized buttons are **hidden** in the UI (the server refuses anyway).
- The design must therefore provide **3 variants of each screen** depending on
  the role (at least: full owner/admin view, reduced operator view).

### 4.2 Security visible in the UI

- All pages except `/login` require being signed in.
- User passwords: **12 to 128 characters**, at least one uppercase letter, one
  lowercase letter, one digit and one symbol among `!@#$%^&*()-_=+,.?` (no
  other character accepted). → provide a real-time **rules indicator**.
- Server admin password: same strength requirements + different from the join
  password.
- Free-text fields that end up in the `.ini` files: `[`, `]`, `/`, `\`, `..`
  and line breaks are forbidden.
- When editing, password fields are **empty = "keep the current one"**.
- Destructive actions (deleting a server / user): **confirmation** mandatory,
  "This cannot be undone".
- Changing one's email or password requires the **current password**.

### 4.3 Server statuses

| Status        | Meaning                           | Tone               |
| ------------- | --------------------------------- | ------------------ |
| `running`     | container running                 | positive           |
| `stopped`     | container stopped                 | neutral            |
| `not created` | never started (no container yet)  | neutral, "pending" |
| `error`       | container in error                | critical           |
| `unknown`     | Docker unreachable / undetermined | warning            |

If the Docker daemon does not respond, **the pages do not crash**: everything
goes to `unknown`. The design must handle this "degraded" case (warning
banner?).

### 4.4 Port state (server detail)

`✅ Accessible` · `❌ Blocked` · `⚠️ Unknown` (public IP not found) ·
`Not probeable` (UDP — neutral, with an explanation on hover).

### 4.5 User feedback

Flash messages after every action: **success**, **error**, **warning**. E.g.
"Server "GT3 Spa" created.", "Could not delete server "X". `<reason>`", "Invalid
CSRF token, please retry.".

---

## 5. Existing features — screen by screen

Current navigation (top bar, hamburger menu on mobile): **Pitlane logo** ·
Dashboard · New server _(owner/admin)_ · Users _(owner/admin)_ · user menu
(email → Account settings, Sign out / Exit impersonation).

### 5.1 Login — `/login`

- Logo + email / password form, "Sign in" button.
- Error message if the credentials are invalid. "Remember me" option supported
  on the security side.
- No navbar. No public sign-up (accounts are created by an owner/admin).

### 5.2 Dashboard — `/`

- **3 counters**: Total servers · Running · Stopped.
- **Grid of server cards**, one per accessible server, sorted by name. Each
  card:
  - name + status badge;
  - track (· layout);
  - max clients;
  - ports (TCP · UDP · HTTP);
    - **Start / Stop / Restart** buttons (if authorized) + **View**.
- **Empty state**: "No servers yet — No Assetto Corsa servers are available to
  you." (to be enriched: "Create your first server" CTA for owner/admin; "ask
  an admin to assign you a server" message for operator).

### 5.3 Server detail — `/server/{id}`

- Back link to the dashboard.
- **Header**: name, status badge, container slug (monospace). Actions: Start /
  Stop / Restart, **Edit** and **Delete** (owner/admin).
- **Configuration block**: track · layout, cars (list), slots, session (type ·
  duration · unit), ports, lobby (Public/Private), password protected
  (Yes/No).
- **Port exposure block**: one row per port with its state (§4.4).
- **Logs block**: text console (last 200 lines), **refreshed every 5 s**,
  auto-scroll if the user is at the bottom. If the server is not running: "The
  server is not running. Logs are available once it starts."

### 5.4 Server creation / edit — `/server/new`, `/server/{id}/edit`

Long form, split into sections (to be rethought as steps, tabs or collapsible
sections):

1. **Identification** — Name (internal, derives the slug) · Server name
   (public).
2. **Track** — Track (searchable list, installed tracks only) · Track layout
   (depends on the track, optional).
3. **Cars** — search field + list of added cars (Remove button per row;
   duplicates allowed).
4. **Access** — Join password (empty = open) · Admin password (empty when
   editing = unchanged) · Max clients (1–64).
5. **Ports** — TCP · UDP · HTTP (pre-filled with the next free triplet on
   creation; explicit error on conflict with another server or reserved port).
6. **Session** — type (Practice/Qualify/Race) · duration · unit
   (minutes/laps).
7. **Weather** — graphic preset (installed list) · air temperature · track
   temperature.
8. **Dynamic track** — toggle + starting grip (%).
9. **Options** — TCP no delay · Register to lobby.

Each field has a help text (see vocabulary §3). Server-side validation with
per-field errors. On save, the `.ini` config is regenerated; a server that is
already running must be **restarted** to pick up the changes (not yet flagged
in the UI — design opportunity).

### 5.5 Server deletion

Delete button on the detail page → confirmation → Pitlane deletes the
container, the config files and the database entry → back to the dashboard with
a message.

### 5.6 Users — `/users` (owner/admin)

- **Table**: Email · Role · number of assigned servers · actions
  (**Impersonate** for the owner, **Edit**, **Delete**).
- **New user** button.
- **User form** (`/users/new`, `/users/{id}/edit`): email · password +
  confirmation (when editing: "Reset password", empty = unchanged) · role
  (admin/operator; never owner) · **assigned servers** (search + list with
  Remove, visible when editing).

### 5.7 Impersonation (owner)

From the users list, the owner "becomes" another account and sees the app as
that account does. The user menu then shows **"Exit impersonation"** instead of
Sign out. → To be made much more visible (persistent banner "You are browsing
as X").

### 5.8 My account — `/account`

- Profile: email.
- Password: current password (mandatory for any change) · new · confirmation.

### 5.9 Installation and first launch

#### Today (outside the UI, for context)

- Deployment via Docker Compose (app + PostgreSQL), Castor task runner.
- The AC server image is built via **SteamCMD** with a Steam account that owns
  Assetto Corsa (issue #82, nearly done).
- The game content (tracks/cars) is **mounted** from the machine, never baked
  into the image.

#### Target: one command, then everything in the browser (Must — see §6)

A pure "file drop" is impossible (Pitlane needs the Docker socket and a
database): the server-side step is reduced to the minimum, the rest happens in
the UI.

1. **A single command on the VPS** installs and launches Pitlane.
2. **Production-ready** installation: ports **80/443**, **automatic HTTPS**
   (Let's Encrypt via Caddy/FrankenPHP). No dev port such as 8000.
3. **Domain**: asked for in the wizard. Without a domain → temporary access by
   IP, then switch over to the domain. Later (optional): free subdomain (e.g.
   `monclub.pitlane.dev`) for groups of friends without a domain.
4. **First-run setup web wizard** (new screen, see §7):
    - **language** choice;
    - creation of the **owner account** (replaces `pitlane:create-owner`);
    - creation of the following **users**;
    - **health checks**: Docker reachable · AC server image / Steam · content
      folder detected · live **port test** (with router/firewall help, see §8).
5. **Final screen** in racing colors ("you're ready to race") with a **"Create
   your first server"** CTA.

---

## 6. Planned features (open GitHub issues)

Roadmap by milestone. Each feature lists what it implies for the UI.

### v0.1 — MVP (nearly done)

| #   | Feature                                           | UI impact                                                                                                                                                                                             |
| --- | ------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| #82 | Legal build of the `ac-server` image via SteamCMD | No screen. Content stays mounted via `AC_CONTENT_DIR`.                                                                                                                                                |
| #20 | Installation / getting-started README             | No screen. Community Discord link: <https://discord.gg/vNaVuc96YH> (to put in a footer / help?). **AGPL-3.0** license (`LICENSE` file in the repository; #20 said MIT, corrected on 3 November 2026). |

### Must — Installation and first-run setup wizard

Top priority: it delivers the "no technical knowledge" promise (see §1).

| Feature                                                                                                                                           | UI impact                                                  |
| ------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------- |
| **One-command** installation, production on 80/443 with automatic HTTPS                                                                           | No screen (see §5.9).                                      |
| **First-run setup web wizard**: language, owner account, users, health checks (Docker, AC/Steam image, content, port test), final screen with CTA | New "Setup" screens (§7). Replaces `pitlane:create-owner`. |
| **Step-by-step network diagnostic + Re-test button**, same engine as in the wizard                                                                | See §8.                                                    |

### v0.2 — Advanced management

#### #21 — Clone a server _(owner/admin)_

- **Clone** button on the server detail.
- Creates a copy named `{name}-copy`, new slug, next free port triplet,
  generated config.
- The join password is copied; a **new admin password is generated** and shown
  only once (the original's is never reused).
- Redirects to the clone's **edit** page + flash message with a link to the new
  server.

#### #22 — Scheduled restart

- **Cron expression** field (e.g. `0 4 _ _ *`) in the server edit page, with a
  **human-readable preview** ("Every day at 04:00").
- On the server detail: **next scheduled restart**.
- → Opportunity: a visual picker (daily/weekly/hour) that generates the cron,
  with an advanced mode.

#### #23 — GUID blacklist (Steam players)

- **Blacklist only**: the official `acServer` only reads `blacklist.txt`. Empty
  list = nobody is excluded. (Whitelist mode was removed on 3 November 2026.)
- **Dedicated section on the server detail**: list of GUIDs (+ optional driver
  name, date added), add form (GUID + name), Remove button.
- **Operators can manage the GUIDs** of their servers (exception to their
  read-only access).

#### #24 — Content management: track and car upload _(owner/admin)_

- New **`/content`** section in the navigation.
- **Tracks / Cars tabs**.
- **`.zip` upload** (automatic extraction to the right place) → provide a drag
  & drop zone, progress, errors.
- List of installed content: name, folder name, **size**, upload date.
- **Delete** per entry, refused if a server uses it (→ show which servers).
- The server forms suggest the installed content (already the case for content
  present on disk).

#### #25 — Sol weather presets

- (Sol = a popular AC weather mod.) Presets listed in **`/content`** (3rd tab),
  `.zip` upload.
- In the server form, the Weather section offers a **"standard weather / Sol
  preset" toggle**.

### v0.3 — Monitoring & UX

#### #26 — CPU / RAM resource monitoring

- **Stats bar** on the server detail: CPU % and RAM (used + % of the limit),
  **refreshed every 5 s**.
- Each container gets a **default memory limit, adjustable per server**
  (today no limit is set).
- **Compact CPU/RAM indicator** on each running server card of the dashboard.
- → Provide sparklines / gauges.

#### #27 — Player connection history

- `join` / `leave` events extracted from the logs: GUID, driver name, car,
  timestamp.
- **"Connection history" tab** on the server detail (chronological table,
  filters likely).
- **Dashboard widget**: number of unique players today, all servers combined.

#### #28 — Crash alerts (Discord + email)

- Detection: a server that is supposed to be running goes to `stopped`/`error`.
- Per server: **Discord webhook URL** and/or **alert email** (independent,
  optional).
- Message: server name, crash time, last log lines.
- **"Alerts" section in the server edit page** (→ a "Send a test" button is
  relevant).

#### #29 — Public status page — `/status`

- **Accessible without signing in**, shareable (e.g. on Discord).
- Lists **public servers only** (lobby = true): name, track, status, **free
  slots**, password indicator.
- Auto-refresh every 30 s. **Minimal style, no navbar or admin controls.**
- **Global setting** (owner only) to enable/disable the page → implies a future
  global **Settings** page.
- → This is the only screen seen by players: it deserves a strong identity
  (community showcase).

#### #30 — REST API

- **API token per user**, generated from the profile page (→ "API token"
  section in Account: generate, copy, revoke).
- Endpoints: server list/detail, start/stop/restart, logs, stats. Same rights
  as the UI, rate limiting.
- OpenAPI/Swagger documentation (likely an `/api/doc` page).

### Later / ideas (not planned)

- **Discord companion (bot)**: e.g. `/race nordschleife gt3` → embed with
  server, password and Join button, results posted afterwards. The **web
  interface remains the foundation** (not everyone has Discord, a bot is tied
  to a single guild); the bot is a complement.
- **Shareable format presets / setlists**: reusable track + car combos that
  can be launched in one click (race weekend, freeroam, drift, league…).
  Pitlane stays an operations platform, formats are layered **on top** as
  presets.
- **Player accounts** (Steam login, "rammer" reporting…): **only if Pitlane
  gets big**, and strictly optional, frictionless — most players just want to
  play.
- **UPnP**: automatic port opening for a personal machine behind a router.
- **Free subdomain** provided by Pitlane (see §5.9).

> Ruled out: "the race weekend as the product's central frame" (too narrow,
> Pitlane must not be locked into one race format).

### New UI surfaces induced by the roadmap

- **First-run setup wizard** (Setup) — Must, see §5.9
- **Content** section (tracks / cars / Sol weather) — #24, #25
- Global **Settings** page (owner) — #29
- Public **Status** page — #29
- **Tabs on the server detail**: Overview · Logs · Players/History · Access
  (GUID) · Stats — #23, #26, #27
- **Additional sections in the server edit page**: Schedule, Alerts, Access
  list mode, Sol weather — #22, #23, #25, #28
- **API token** section in Account — #30
- **Dashboard widgets**: players of the day, CPU/RAM per card — #26, #27

---

## 7. Inventory of screens to mock up

| #   | Screen                                                |        Exists         | Roles                                  | Notes                                                                     |
| --- | ----------------------------------------------------- | :-------------------: | -------------------------------------- | ------------------------------------------------------------------------- |
| 1   | Login                                                 |          ✅           | public                                 |                                                                           |
| 2   | Dashboard                                             |          ✅           | all                                    | + empty states, Docker down, v0.3 widgets                                 |
| 3   | Server detail                                         |          ✅           | all                                    | to move to tabs; variants by status and by role                           |
| 4   | Server creation                                       |          ✅           | owner/admin                            | long form → steps/sections                                                |
| 5   | Server edit                                           |          ✅           | owner/admin                            | + Schedule, Alerts, GUID mode, Sol                                        |
| 6   | Deletion confirmation (modal)                         |          ✅           | owner/admin                            | server and user                                                           |
| 7   | Users list                                            |          ✅           | owner/admin                            |                                                                           |
| 8   | User creation / edit                                  |          ✅           | owner/admin                            | server assignment                                                         |
| 9   | My account                                            |          ✅           | all                                    | + API token (v0.3)                                                        |
| 10  | Impersonation banner                                  | ⚠️ (in the menu only) | owner                                  |                                                                           |
| 11  | Content — Tracks / Cars / Weather                     |      🔜 #24 #25       | owner/admin                            | zip upload, list, deletion                                                |
| 12  | GUID blacklist tab                                    |        🔜 #23         | all (operator included)                |                                                                           |
| 13  | Player history tab                                    |        🔜 #27         | all                                    |                                                                           |
| 14  | CPU/RAM stats                                         |        🔜 #26         | all                                    | detail + dashboard card                                                   |
| 15  | Public Status page                                    |        🔜 #29         | public                                 | "showcase" identity                                                       |
| 16  | Global Settings                                       |        🔜 #29         | owner                                  |                                                                           |
| 17  | API docs                                              |        🔜 #30         | signed in                              | probably standard Swagger                                                 |
| 18  | Error pages 403 / 404 / 500                           |           —           | all                                    |                                                                           |
| 19  | Setup wizard — language, domain, owner account, users |        🔜 Must        | public (1st visit, before any account) | replaces `pitlane:create-owner`; temporary access by IP possible          |
| 20  | Setup wizard — health checks                          |        🔜 Must        | owner                                  | Docker, AC/Steam image, content, port test; shared diagnostic engine (§8) |
| 21  | Setup wizard — final screen                           |        🔜 Must        | owner                                  | racing mood, "Create your first server" CTA                               |

States to provide everywhere: **loading**, **empty**, **error**, **Docker
unreachable**, **action success/error** (flash or toast), **mobile**.

---

## 8. Design constraints and leads

### Product constraints

- "Real-time" data refreshed at regular intervals: logs and stats every 5 s,
  Status page every 30 s.
- **Responsive** is mandatory; the typical mobile use is "restart a crashed
  server from your phone".
- Accessibility: full keyboard navigation, visible focus, WCAG AA contrast.
- **Multilingual eventually**: the interface, English-only today, will be
  translated into many languages. The design must take this into account:
  - texts that grow longer (German, French: up to +30 to 40 % compared to
    English) → no pixel-fitted labels, buttons and tabs that tolerate longer
    text, no text baked into images;
  - dates, times, numbers and file sizes formatted according to the language
    (player history, next scheduled restart, content sizes);
  - right-to-left scripts (Arabic, Hebrew) to keep in mind if they are among
    the targeted languages;
  - a **language selector** to place: Login page, Account settings, public
    Status page (which could follow the visitor's browser language).
- Assetto Corsa-specific vocabulary (track and car names, GUID, Sol) and
  technical values (container slug, ports, cron expressions) are not
  translated.

### Leads for the new interface

- **Paddock universe**: the name "Pitlane" invites motorsport vocabulary and
  visual codes (start lights for statuses, timing typography, checkered flags,
  telemetry).
- **Legibility first**: the dashboard's critical information is "what is
  running / what is broken" → very visible statuses, sort or filter by status,
  search when there are many servers.
- **The server detail as a "cockpit"**: status, connected players, CPU/RAM,
  ports, logs, actions — all in the same place.
- **A less intimidating server form**: group into steps, smart defaults,
  contextual help, summary before creation, "restart required" indication
  after editing a running server.
- **Educational network diagnostic**: a "Blocked" port is never displayed
  alone. For each case (VPS firewall, hosting provider's security group, NAT /
  router), a **step-by-step guide** explains what to do, with the server's
  ports already filled in, and a **Re-test** button lets you check right away.
  **A single diagnostic engine**, reused in the first-run setup wizard (§5.9)
  and in the Port exposure block of the server detail (§5.3).
- **Logs**: comfortable monospace console, pause/resume of auto-scroll, copy,
  search, coloring of join/leave/error lines.
- **Clear distinction of roles**: an operator must immediately understand why
  they only see some servers and cannot edit everything.
- **Public Status page**: showcase for the community, potentially customizable
  (community logo/name).
