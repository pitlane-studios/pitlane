# Pitlane — Experience Spine

> Imported from the private design repository on 2026-12-06 and translated
> from French. Snapshot of the 2026-11-03 design work; GitHub issues are the
> source of truth for scope.

## Information Architecture

```text
PITLANE
│
├── PUBLIC (no account)
│   ├── Login ................................ /login
│   ├── ★ Forgot password .................... /reset-password
│   ├── ★ Activate my account (invitation) ... /invite/{token}
│   └── Server status ........................ /status              🔜#29
│
├── FIRST RUN — wizard (once only)                                   Must
│   ├── 1  Welcome + language ................ /setup
│   ├── 2  Access address (domain or IP, HTTPS)
│   ├── 3  Owner account
│   ├── 4  Team (invite, optional step)
│   ├── 5  Health checks (+ network guide, Re-test button)
│   └── 6  Ready to race → "Create your first server"
│
├── SIGNED-IN APP
│   │
│   ├── SERVERS (home) ....................... /
│   │   ├── Fleet view: counters, widgets, cards, status filter, search
│   │   ├── New server [O/A] ................. /servers/new
│   │   │     steps: Identity → Track → Cars → Session & weather
│   │   │            → Access & ports → Review
│   │   └── Server {name} .................... /servers/{id}
│   │       ├── Overview (cockpit): status, actions, CPU/RAM,
│   │       │   ports, next restart
│   │       │   └── Network diagnostic (step by step + Re-test)  /servers/{id}/network
│   │       ├── Drivers: ★ on track now + history  🔜#27
│   │       ├── Logs
│   │       ├── GUID blacklist [Op included]                  🔜#23
│   │       ├── Config (read-only for Op)
│   │       └── Edit [O/A] ................... /servers/{id}/edit
│   │             sections: Identity · Track · Cars · Access · Ports
│   │             · Session · Weather (std/Sol) · Dynamic track
│   │             · Schedule 🔜#22 · Alerts 🔜#28 · Options
│   │
│   ├── CONTENT [O/A] ........................ /content           🔜#24 #25
│   │   ├── Tracks ........................... /content/tracks
│   │   ├── Cars ............................. /content/cars
│   │   └── Sol weather ...................... /content/weather
│   │
│   ├── USERS [O/A] .......................... /users
│   │   ├── Invite user ...................... /users/new
│   │   └── User {email} ..................... /users/{id}  (role, assigned servers)
│   │
│   ├── ★ ACTIVITY JOURNAL [O/A] ............. /activity
│   │     who did what · crashes · scheduled restarts
│   │
│   ├── SETTINGS [O] ......................... /settings
│   │   ├── General (community name + logo, default language)
│   │   ├── Status page                                        🔜#29
│   │   ├── ★ Address & HTTPS (switch from IP to domain)
│   │   ├── ★ Email (SMTP)
│   │   ├── ★ System health (wizard checks + Re-test)
│   │   └── ★ About & updates
│   │
│   ├── MY ACCOUNT (everyone) ................ /account
│   │   ├── Profile & language
│   │   ├── Password
│   │   └── API token                                          🔜#30
│   │
│   └── HELP
│       ├── API docs ......................... /api/doc          🔜#30
│       └── ★ Help & community (network guides, FAQ, Discord, license)
│
└── ELEMENTS COMMON TO ALL PAGES (banners, modals, errors)
    ├── Banners: impersonation "You are browsing as X" · Docker
    │   unreachable (link to System health) · "Restart required"
    ├── Modals: delete server / user / content · clone
    │   · .zip upload · ★ stop a server with drivers on track
    └── Errors: 403 · 404 · 500 · ★ 503 (Pitlane is starting or under maintenance)
        · ★ session expired · ★ invitation link expired

Legend: [O] owner · [A] admin · [Op] operator · 🔜#n planned in an issue · ★ missing from the concept
```

## Key Screen — Mobile Zoning

Key screen: **Server {name} — Overview (cockpit)**, `/servers/{id}`. Typical
mobile use: restarting a crashed server from a phone ([PRODUCT.md §8](PRODUCT.md)).
Zones only, no styling or fine labels.

![Server cockpit — mobile zoning, nominal and error variants](wireframes/cockpit-mobile-zoning.svg)

| Zone | Role | Importance | Share of the visible screen |
| --- | --- | --- | --- |
| A | find your bearings, go back | P3 | ~6 % |
| B | impersonation, Docker unreachable, restart required | P1 when present, otherwise absent | 0–8 % |
| C | answer to "is it running?" | **P1** | ~20 % |
| D | crash, blocked port: why and what to do | **P1**, only on error | ~22 % |
| E | drivers on track, resources, next restart | P2 | ~20 % (less on error) |
| F | switch between Drivers, Logs, GUID, Config | P2 | ~7 % |
| G | sub-view detail | P3 | below the fold |
| H | start, stop, restart | **P1** | ~12 %, always visible |

Rules:

- **H is pinned to the bottom**: the primary action stays under the thumb and
  never scrolls.
- **Above the fold: A to F + H.** Diagnosis happens without scrolling; G is the
  only zone that scrolls.
- **D exists only on error.** It slots in between C and E and pushes E down: the
  screen reorders its priorities according to the state.
- **B pushes the rest down** and never covers C.

## Key Screens — Wireframes

Three main screens in low fidelity, black and white. The numbers (or letters) in
the wireframes refer to the tables. Shape carries status; the colour from
[DESIGN.md](DESIGN.md) is added on top and never replaces it.

Why these three screens: the **fleet view** answers "what is running, what is
broken"; the **mobile cockpit** carries the key use "restart a crashed server
from a phone"; the **Access & ports** step of the new server wizard concentrates
the most business rules (passwords, ports, conflicts).

Common legend: ■ running · □ stopped · ⬚ not created · ⊠ error · `?` unknown.
Solid line = always there · dashed = conditional or planned (🔜) · black block =
primary action (one per view, `{components.button-primary}`).

### 1. Servers — Fleet view · `/` · desktop

![Servers, fleet view — wireframe](wireframes/01-fleet-view.svg)

| # | Zone | What | How it works |
| --- | --- | --- | --- |
| 1 | App bar | PITLANE logo · SERVERS · CONTENT · USERS · ACTIVITY · SETTINGS · ? HELP · driver code + name ▾ | Links hidden according to role (Op: SERVERS only). The ▾ menu opens My account, Language, Sign out (or Exit impersonation). |
| 2 | System banner | E.g. "⚠ Docker is not responding…" + VIEW SYSTEM HEALTH → | Absent by default. Pushes the page down, covers nothing. Stacked in this order: impersonation, Docker, restart required. |
| 3 | Header | SERVERS title · + NEW SERVER | Button visible to owner/admin only. Opens `/servers/new`. |
| 4 | Counters | TOTAL · RUNNING · STOPPED · ERRORS · DRIVERS TODAY 🔜#27 | Each counter is a button: click = applies the matching filter (5). ERRORS gets a thick frame as soon as it is above 0. |
| 5 | Search, filters, sort | "Search for a server, a track…" field (shortcut `/`) · ALL · RUNNING · STOPPED · ERROR · UNKNOWN (with counts) · SORT ▾ | Instant search on name, slug, track. Only one status filter active. Default sort is **problems first** (error, unknown, running, stopped, not created), then by name. Other sorts: name, drivers. Filter, sort and search live in the URL. |
| 6 | Server row `{components.server-row}` | POS · status square · NAME · TRACK · STATUS · CPU 🔜#26 · DRIVERS n/max | Click or Enter on the row = expands it in place (7). Only one row expanded at a time. POS = rank in the current sort. |
| 7 | Expanded row | PORTS (TCP/UDP/HTTP + state) · RESOURCES (CPU, RAM, next restart) · STOP · RESTART · OPEN COCKPIT → | Actions depend on status (see mechanics). OPEN COCKPIT leads to `/servers/{id}`. Esc collapses. |
| 8 | Quick action on hover | ▶ START (stopped, not created) · ↻ RELAUNCH (error) | Appears on row hover or focus, in the CPU column. Saves expanding the row for the most common action. |
| 9 | Freshness | "Updated 3 s ago · auto every 5 s" · ⏸ PAUSE | Silent refresh every 5 s. PAUSE freezes the data (useful for reading or taking a screenshot). |

#### Fleet view states

| State | What the screen shows |
| --- | --- |
| Rest | All rows collapsed, "problems first" sort, ALL filter. The last expanded row is reopened when coming back from the cockpit. |
| Hover | Row: 2 px frame + quick action (8). Counter and filter: underlined. Secondary button: inverted fill. Status square: tooltip with the status word. |
| Focus | Order: bar → banner → NEW SERVER → counters → search → filters → sort → list. The list is **a single tab stop**: ↑ ↓ move from row to row, Enter expands, Tab walks through the actions of the expanded row, Esc collapses. 2 px ring offset by 2 px on every active element. |
| Error — action | The action fails: the button goes back to its state, a message under the row says why ("Unable to start DRIFT-EBISU: port 9601 in use.") + error flash. |
| Error — network | Pitlane stops responding: footer "Connection lost · retrying in 5 s", data marked STALE with the time of the last reading; action buttons are disabled. |
| Error — Docker | Banner (2), all statuses become UNKNOWN, actions disabled with the reason on hover. The page never crashes. |
| Empty — no server (O/A) | No more list or filters: "No servers yet." + CREATE YOUR FIRST SERVER. |
| Empty — operator without a server | "No server is assigned to you. Ask an admin to give you one." No CTA. |
| Empty — search or filter | "No server matches "akn"." + CLEAR FILTERS. Counters stay visible. |
| Loading — first visit | Six hatched skeleton rows, counters at "—". No full-screen indicator. |
| Loading — action | Button disabled with an in-progress label ("STOPPING…"), transitional status ("STOPPING…") until Docker confirms; after 30 s, error. |

#### Fleet view mechanics

| Case | Behaviour |
| --- | --- |
| Actions by status | Running: STOP, RESTART · Stopped: START · Not created: START (creates the container) · Error: RELAUNCH, VIEW LOGS · Unknown: no action. |
| Status changing before your eyes | The sort does not reorder the list while a row is hovered, focused or expanded. The row that changed gets a "changed" marker; the list reorders on the next calm refresh. |
| Running but port blocked | RUNNING status + "1 port blocked" marker on the row; the detail is in the expanded row and in the cockpit (zone D). |
| Stop with drivers on track | Confirmation: "12 drivers on track will be disconnected." STOP ANYWAY / CANCEL. |
| Operator role | Sees only their servers; counters computed on that scope and subtitle "Your 2 servers". No NEW SERVER. Start/stop/restart actions present. |
| Impersonation | `{components.impersonation-banner}` at the very top; the page shows exactly the view of the impersonated account. |
| Many servers (20+) | Search and filters are enough; no pagination, the timing tower stays one continuous column. |
| Long names, translation | Name truncated with "…" and full name on hover; filter and button labels have no fixed width. |

### 2. Server cockpit · `/servers/{id}` · mobile 375 × 812

![Mobile server cockpit — nominal and error wireframe](wireframes/02-server-cockpit-mobile.svg)

The letters match the zones of the [mobile zoning](wireframes/cockpit-mobile-zoning.svg).

| Zone | What | How it works |
| --- | --- | --- |
| A | ‹ SERVERS · ⋮ menu | Back to the fleet view (this server's row expanded). ⋮ opens EDIT · CLONE 🔜#21 · NETWORK DIAGNOSTIC · DELETE; for an operator, only NETWORK DIAGNOSTIC. |
| B | Conditional banner, e.g. "Config changed: restart to apply it." RESTART | Present only when needed (impersonation, Docker unreachable, restart required). |
| C | POS · NAME · slug · square + STATUS · duration ("for 2 h 14" / "stopped at 21:42") · track · drivers n/max in large type | Read-only. Answers "is it running?" without scrolling. |
| D | Cause + next step: title, exit code, last error line, likely cause, "What to do", VIEW LOGS · CHANGE TRACK | Exists only on error or blocked port. Slots in between C and E. The buttons depend on the cause (missing track, port in use, blocked port → NETWORK DIAGNOSTIC →). |
| E | PORTS (3 states) · CPU · RAM · next restart | Tapping a port opens its explanation (UDP: "Not probeable, this is not an error."). Resources refreshed every 5 s. Reduced on error. |
| F | DRIVERS · LOGS · ACCESS · CONFIG | Horizontally scrolling tabs. Default tab: DRIVERS if running, LOGS otherwise. The active tab is in the URL. |
| G | Tab content. DRIVERS: driver code, name, car, time on track; LOGS: PAUSE · COPY · Filter, timestamped lines (JOIN, INFO, ERROR, EXIT) | The only zone that scrolls. Logs: auto-follow at the bottom; if you scroll up, following stops and a "↓ 12 new lines" pill offers to jump back. |
| H | Running: STOP · RESTART · Stopped / not created: ▶ START · Error: ▶ RELAUNCH | Pinned to the bottom, always visible, 44 px targets. On error, a single full-width action. |

#### Cockpit states

| State | What the screen shows |
| --- | --- |
| Rest | Nominal variant: C, E, F, G (DRIVERS), H with STOP and RESTART. |
| Hover (pointer only) | Inverted buttons, underlined tabs, tooltip on port states. On touch, nothing depends on hover: the explanation opens on tap. |
| Focus | "Skip to actions" skip link first. Order: A → B → D → E ports → F tabs (← → between tabs) → G → H. Scrolling keeps the focused element above H. |
| Error — server | Error variant: D appears, E reduced, F on LOGS, H = RELAUNCH. |
| Error — action | The action fails: H goes back to its state, the message shows at the top of G ("The restart failed: …") and stays until the next action. |
| Error — access | Server removed from the operator during the visit → 403 page "This server is no longer assigned to you." Server deleted → 404 "This server has been deleted." + back to the fleet. |
| Error — network | "Connection lost" in B, values marked STALE, H disabled. |
| Empty | DRIVERS: "Nobody on track. Last departure at 20:15." · LOGS when stopped: "The server is not running. Logs will appear when it starts." · ACCESS: "Blacklist empty: no driver is excluded." · Not created: ports "not tested yet", no resources. |
| Loading | Skeletons in C and E on first display. After an action: H button disabled, label "RESTARTING…", C shows the steps (Stopping → Starting → Running). After 30 s, error state. |

#### Cockpit mechanics

| Case | Behaviour |
| --- | --- |
| Five statuses | Running (H: STOP, RESTART) · Stopped (H: START) · Not created (H: START, "creates the container") · Error (D + RELAUNCH) · Unknown (Docker banner, H disabled with the reason). |
| Ports | ACCESSIBLE · BLOCKED · UNKNOWN (public IP not found) · NOT PROBEABLE (UDP, neutral). A blocked port on a running server opens D: "Drivers cannot join." + NETWORK DIAGNOSTIC →. |
| Stop with drivers on track | Confirmation that gives the number of drivers before STOP or RESTART. |
| Repeated crashes | D: "Stopped 3 times in 10 minutes." RELAUNCH remains possible, EDIT is highlighted. |
| Scheduled restart nearby 🔜#22 | E: "Scheduled restart in 4 min." |
| Config changed while running | Banner B "restart to apply it" until the next restart. |
| Operator role | No EDIT, CLONE, DELETE. CONFIG read-only. ACCESS (GUID 🔜#23) editable. |
| Desktop | Same zone order; H moves into the header, to the right of C. |

### 3. New server — step 5 "Access & ports" · `/servers/new` · desktop

![New server, Access & ports — wireframe](wireframes/03-new-server-access-ports.svg)

| # | Zone | What | How it works |
| --- | --- | --- | --- |
| 1 | Header | ‹ CANCEL · NEW SERVER · "Draft saved at 14:32" | Draft saved at every step change and after 2 s without typing. CANCEL asks whether to keep the draft. |
| 2 | Steps | 1 IDENTITY · 2 TRACK · 3 CARS · 4 SESSION & WEATHER · 5 ACCESS & PORTS · 6 REVIEW | Completed steps (✓) are clickable; upcoming steps (dashed) are not clickable while the current step has errors. |
| 3 | Join password | Optional field, eye, help "Drivers enter it in the game." | Empty = open server, stated plainly under the field. Characters `[ ] / \` and `..` rejected. |
| 4 | Admin password | Required field, eye, GENERATE, list of rules | Rules tick off as you type. GENERATE fills in a compliant password and shows it in clear text once. "Never shown again after creation." |
| 5 | Slots | − · number · + | From 1 to 64, direct entry or buttons. |
| 6 | Visibility | PRIVATE (not listed) · PUBLIC (lobby + Status page) | Radio. PRIVATE checked by default. |
| 7 | Ports | TCP · UDP · HTTP pre-filled, state under each field, RESET SUGGESTIONS | Pitlane proposes the next free triplet. Availability checked on every change. |
| 8 | Port in error | Thick frame, "✗ Already used by LEAGUE-MONZA.", USE 8083 | The button replaces the value with the next free port. |
| 9 | Summary | Choices from steps 1 to 4 with EDIT · "What are the 3 ports for?" | EDIT goes back to the step, then NEXT comes back here. The help stays visible throughout the step. |
| 10 | Navigation | ‹ PREVIOUS · "Step 5 of 6 · 1 field to fix" · NEXT: REVIEW › | PREVIOUS keeps the input. NEXT with errors: stays on the step and puts the focus on the first field in error. |

#### New server states

| State | What the screen shows |
| --- | --- |
| Rest | Ports pre-filled and free, slots at 24, PRIVATE checked, passwords empty, no rule shown. |
| Hover | Completed steps underlined, buttons inverted, tooltip on the ✓/✗ of the ports. |
| Focus | On arriving at the step, focus goes to the ACCESS title (announced to screen readers). Focused field: thick frame + ring. The admin password rule list appears on focus and is announced as you type. |
| Error — field | Check on leaving the field (except password rules, live). Message under the field, thick frame, "n fields to fix" counter in bar 10. |
| Error — on submit | Port taken by another server in the meantime: back to this step with the error on the port and a suggestion. |
| Empty | Empty join password = valid state ("Server open to everyone"). Empty admin password on NEXT = "Required" error. |
| Loading | Port changed: "Checking…" under the field, then ✓ or ✗. Draft: "Saving…" then the time. NEXT disabled during a check in progress. |

#### New server mechanics

| Case | Behaviour |
| --- | --- |
| Admin password rules | 12 to 128 characters, uppercase letter, lowercase letter, digit, symbol among `!@#$%^&*()-_=+,.?`, nothing else; different from the join password. |
| Reserved ports | 22, 25, 80, 443, 3306, 5432, 6379, 8000, 8080…: "8080 is reserved by the machine." + next free port. |
| Conflict with a server | "Already used by {NAME}." + USE {free port}. |
| TCP = HTTP | Error on HTTP: "Must differ from the TCP port." TCP = UDP is allowed (that is the norm). |
| Going back | PREVIOUS and EDIT keep all the input, passwords included, until creation. |
| Draft | Returning to `/servers/new` offers "Resume the draft GT4 Cup Nürburgring?" RESUME / START OVER. |
| Operator role | No access: NEW SERVER hidden, direct URL → 403. |
| After creation | Review → CREATE SERVER → cockpit of the new server, status NOT CREATED, H = START, flash "Server GT4 Cup Nürburgring created." |

### Validated decisions

Validated one by one with the maintainer on 2026-11-03:

- Default sort of the fleet view: **problems first** (error, unknown, running,
  stopped, not created), then by name.
- Counters clickable as filters; **quick action on row hover** (START,
  RELAUNCH).
- **Transitional statuses** on the UI side ("STOPPING…", "STARTING…") until
  Docker confirms; error after **30 s**.
- **Frozen order** while a row is hovered, focused or expanded; "changed"
  marker; reordering on the next calm refresh.
- Default cockpit tab **depends on status**: DRIVERS when running, LOGS
  otherwise.
- New server: **automatic draft**, **GENERATE** button, **PRIVATE** visibility
  by default, **24 slots** by default.

## Key Flows

Four journeys, each with a named character and a high point. Written from
[PRODUCT.md](PRODUCT.md) and the 2026-11-03 brainstorming, validated by the
maintainer on 2026-11-03. The zones (A–H, 1–10) refer to the wireframes above.

### Flow 1 — First run: from the command to the first driver on track

**Léo**, 29, organizes GT3 races on Thursday evenings with eight friends. He is
fed up with the "rammers" on public servers. He rents a VPS at €6 per month and
has never touched Docker. Tuesday, 21:00, two days before the race.

1. Léo copies the install command from the README and pastes it into his SSH
   terminal. This is the only step outside the browser. The terminal ends with
   "Open <http://203.0.113.7> to continue".
2. **Welcome + language** (`/setup`, step 1): he picks French.
3. **Access address** (step 2): no domain, he keeps the IP. Pitlane points out
   that he can switch to a domain later in Settings › Address & HTTPS.
4. **Owner account** (step 3): email and password; the rules tick off as he
   types.
5. **Team** (step 4): he skips it, it is optional.
6. **Health checks** (step 5): Docker ✓, AC image ✓, content ✓ ("43 tracks, 120
   cars"), port test ⊠ blocked. The "VPS firewall" guide opens with the command
   already filled in for his ports; Léo pastes it, clicks RE-TEST: ✓.
7. **Ready to race** (step 6): CREATE YOUR FIRST SERVER.
8. **New server** (`/servers/new`): THURSDAY GT3 · Spa · three GT3 cars ·
   20-lap race. At the Access & ports step, he sets a join password, clicks
   GENERATE for the admin password, keeps the proposed ports and PRIVATE.
   Review → CREATE SERVER.
9. **Cockpit**: status NOT CREATED, H = START. He taps the button: "STARTING…",
   then RUNNING, ports ACCESSIBLE.
10. **High point**: Léo posts the server name and password in the group's
    Discord. Five minutes later, the DRIVERS tab shows "ON TRACK · 1" with his
    friend's code. Less than 30 minutes since the command, and not a single
    `.ini` file opened.

#### If it goes wrong (Flow 1)

- Docker unreachable at step 5: the wizard blocks on that check, explains the
  likely cause and offers RE-TEST; no way to go further without it.
- The port test still fails after the guide: move on to the next case (hosting
  provider's security group), same engine as the network diagnostic (Flow 3).
- Léo closes the tab in the middle of the wizard: on return, the wizard resumes
  at the last completed step.

Surfaces: `/setup` 1 to 6 · `/servers/new` · `/servers/{id}`.

### Flow 2 — Mobile restart: the server crashes mid-evening

**Inès** administers DRIFT-EBISU, a public drift server followed by a Discord
community of 200 members. Saturday, 22:58, at a restaurant. Her phone buzzes:
Discord alert "DRIFT-EBISU stopped" 🔜#28 (until alerts exist, a member warns
her).

1. Inès taps the alert link: the **cockpit** of DRIFT-EBISU opens directly. If
   her session has expired: login, then back to this cockpit.
2. Error variant: C "ERROR · stopped at 22:58", D "The server process stopped
   (code 139). What to do: relaunch; if it happens again, check the logs."
3. She taps ▶ RELAUNCH (H, full width, under the thumb). No confirmation: 0
   drivers on track.
4. C shows the steps Stopping → Starting → Running, in about ten seconds.
5. **High point**: C goes RUNNING, ports ACCESSIBLE; two minutes later, DRIVERS
   shows 7/24. Inès puts her phone away. Under a minute, no computer, no SSH.

#### If it goes wrong (Flow 2)

- Another crash right after: D "Stopped 2 times in 5 minutes", VIEW LOGS
  highlighted.
- Docker unreachable: banner B, H disabled with the reason, link to System
  health.
- Inès is an operator of this server: same journey, only the configuration
  actions are absent.

Surfaces: `/login` (if session expired) · `/servers/{id}` (mobile).

### Flow 3 — Blocked port: "we can't see you in the lobby"

**Karim** organizes a ten-driver league. He hosts at home, on a mini-PC behind
his router. The eve of the Monza round, 20:00; he has just created
LEAGUE-MONZA as PUBLIC. On Discord: "We can't see you in the lobby."

1. **Fleet view**: LEAGUE-MONZA RUNNING, with the "2 ports blocked" marker.
2. **Cockpit**: D "Drivers cannot join. TCP 9602 and HTTP 8083 are blocked."
   NETWORK DIAGNOSTIC →.
3. **Network diagnostic** (`/servers/{id}/network`), step by step: server
   listening ✓ · machine firewall ✓ · router port forwarding ⊠. Pitlane
   detected a private address (192.168.1.42) and shows the "Router / NAT"
   guide: the three forwards to create, values already filled in, each with
   COPY.
4. Karim opens his router interface in another tab and adds the three forwards.
5. He comes back and clicks RE-TEST: "Checking…", then TCP ✓, HTTP ✓, UDP NOT
   PROBEABLE ("this is not an error").
6. **High point**: the diagnostic turns green from top to bottom, D disappears
   from the cockpit, LEAGUE-MONZA shows up in the lobby. A driver confirms on
   Discord: "All good, I can see you."

#### If it goes wrong (Flow 3)

- Still blocked after the router: next step of the guide ("your internet
  provider may be sharing your IP address") + link to Help & community.
- Public IP not found: ports UNKNOWN, explanation and RE-TEST.
- Karim leaves the page during the check: the result waits for him on return.

Surfaces: `/` · `/servers/{id}` · `/servers/{id}/network`.

### Flow 4 — Delegating: share the controls, not root

**Sacha**, owner of the instance, runs a small network of six servers. Noé, a
trusted moderator, must be able to restart TOUGE-AKINA and DRIFT-EBISU and
exclude "rammers", without access to the machine or the configuration. Sunday
afternoon.

1. **Users** (`/users`) → INVITE USER: Noé's email, role OPERATOR, assigned
   servers TOUGE-AKINA and DRIFT-EBISU. SEND INVITATION.
2. Noé receives the email, opens **Activate my account** (`/invite/{token}`),
   picks his language and his password. He lands on the fleet view: "Your 2
   servers", no NEW SERVER.
3. Sacha checks: Noé's sheet → VIEW PITLANE AS NOÉ (impersonation, reserved to
   the owner). Banner "You are browsing as Noé"; two servers, CONFIG read-only,
   ACCESS editable. EXIT IMPERSONATION.
4. Tuesday evening, a "rammer" on TOUGE-AKINA. Noé opens the cockpit, ACCESS tab
   🔜#23, adds the GUID to the blacklist, then RESTART.
5. **High point**: Wednesday morning, Sacha opens the **Activity journal**:
   "Noé added 76561198… to the TOUGE-AKINA blacklist" · "Noé restarted
   TOUGE-AKINA at 22:14". The problem was solved without Sacha, without a
   shared password or a system account.

#### If it goes wrong (Flow 4)

- Email (SMTP) not configured: Pitlane shows the invitation link to copy and
  send yourself.
- Invitation link expired: page "This link has expired, request a new one"; on
  Sacha's side, RESEND INVITATION.
- Noé tries a configuration URL: 403 "Your role does not allow editing this
  server."

Surfaces: `/users` · `/users/new` · `/invite/{token}` · `/` (operator view) ·
`/servers/{id}` · `/activity`.
