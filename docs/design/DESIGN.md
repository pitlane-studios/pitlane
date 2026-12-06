---
name: Pitlane
description: Self-hosted admin panel for Assetto Corsa servers, read like a live timing tower.
colors:
  bg: "#090909"
  surface: "#242424"
  fg: "#bdbfc0"
  brand: "#67bbeb"
  status-running: "#24cf82"
  status-unknown: "#f3d24b"
  status-error: "#ee3537"
typography:
  display:
    fontFamily: "Saira Condensed, sans-serif"
    fontSize: "112px"
    fontWeight: 800
    lineHeight: 0.82
    letterSpacing: "-0.01em"
  headline:
    fontFamily: "Saira Condensed, sans-serif"
    fontSize: "46px"
    fontWeight: 700
    lineHeight: 1
  title:
    fontFamily: "Saira Condensed, sans-serif"
    fontSize: "27px"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.02em"
  panel-title:
    fontFamily: "Saira Condensed, sans-serif"
    fontSize: "24px"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "0.03em"
  body:
    fontFamily: "Saira, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.4
    fontFeature: "\"tnum\""
  body-small:
    fontFamily: "Saira, sans-serif"
    fontSize: "14px"
    fontWeight: 400
    lineHeight: 1.35
    fontFeature: "\"tnum\""
  label:
    fontFamily: "Saira Condensed, sans-serif"
    fontSize: "17px"
    fontWeight: 600
    lineHeight: 1
    letterSpacing: "0.05em"
  button:
    fontFamily: "Saira Condensed, sans-serif"
    fontSize: "15px"
    fontWeight: 600
    lineHeight: 1
    letterSpacing: "0.05em"
  label-small:
    fontFamily: "Saira Condensed, sans-serif"
    fontSize: "14px"
    fontWeight: 500
    lineHeight: 1
    letterSpacing: "0.08em"
rounded:
  none: "0px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "24px"
  2xl: "48px"
components:
  button-primary:
    backgroundColor: "{colors.brand}"
    textColor: "{colors.bg}"
    typography: "{typography.button}"
    rounded: "{rounded.none}"
    padding: "0 14px 0 12px"
    height: "34px"
  button-secondary:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.brand}"
    typography: "{typography.button}"
    rounded: "{rounded.none}"
    padding: "0 14px 0 12px"
    height: "34px"
  server-row:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    typography: "{typography.title}"
    rounded: "{rounded.none}"
    height: "56px"
  position-cell:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.fg}"
    rounded: "{rounded.none}"
    width: "52px"
  status-square:
    rounded: "{rounded.none}"
    size: "14px"
  counter-label:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.fg}"
    typography: "{typography.label}"
    rounded: "{rounded.none}"
    padding: "8px 16px"
  counter-value:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    typography: "{typography.headline}"
    rounded: "{rounded.none}"
    padding: "8px 16px"
  panel:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    rounded: "{rounded.none}"
    padding: "16px 20px 12px"
  driver-code:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.fg}"
    rounded: "{rounded.none}"
    width: "60px"
    height: "40px"
  impersonation-banner:
    backgroundColor: "{colors.brand}"
    textColor: "{colors.bg}"
    typography: "{typography.body}"
    rounded: "{rounded.none}"
    padding: "0 12px"
    height: "60px"
  button-primary-hover:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.brand}"
  button-secondary-hover:
    backgroundColor: "{colors.brand}"
    textColor: "{colors.bg}"
  button-disabled:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    typography: "{typography.button}"
    rounded: "{rounded.none}"
    height: "34px"
  icon-button:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.brand}"
    rounded: "{rounded.none}"
    size: "34px"
  input:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    typography: "{typography.body}"
    rounded: "{rounded.none}"
    padding: "0 12px"
    height: "34px"
  chip:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.brand}"
    typography: "{typography.button}"
    rounded: "{rounded.none}"
    padding: "0 14px 0 12px"
    height: "34px"
  chip-selected:
    backgroundColor: "{colors.brand}"
    textColor: "{colors.bg}"
  tag:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    typography: "{typography.label-small}"
    rounded: "{rounded.none}"
    padding: "4px 8px"
  app-bar:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.brand}"
    typography: "{typography.label}"
    padding: "0 24px"
    height: "56px"
  tab:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.brand}"
    typography: "{typography.label}"
    padding: "0 16px"
    height: "56px"
  tab-selected:
    textColor: "{colors.fg}"
  menu-item:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.brand}"
    typography: "{typography.label}"
    rounded: "{rounded.none}"
    padding: "12px 16px"
  stepper-cell:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.fg}"
    typography: "{typography.panel-title}"
    width: "52px"
    height: "56px"
  stepper-cell-current:
    backgroundColor: "{colors.fg}"
    textColor: "{colors.bg}"
  dialog:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    rounded: "{rounded.none}"
    padding: "16px 20px 12px"
  pitboard-numeral:
    backgroundColor: "{colors.bg}"
    textColor: "{colors.fg}"
    typography: "{typography.display}"
    padding: "24px"
---

<!-- markdownlint-disable MD013 MD024 MD025 MD036 -- imported from the design repository; long lines, repeated "Named Rules" headings and the emphasised north star kept as in the source -->

# Design System: Pitlane

> Imported from the private design repository on 2026-12-06 (source already in English). Snapshot of the 2026-11-03 design work; GitHub issues are the source of truth for scope.

## Overview

**Creative North Star: "The Timing Tower"**

Pitlane reads like the timing tower of a race broadcast. Every server is a numbered row on a black column: a position cell, a status square, a condensed uppercase name, the track, the status word, the slots aligned right. The person running ten servers sees at a glance what is running and what is broken, the way a viewer reads the order of a race without reading every name.

The system is dense and dark, built for scanning. Colour is rationed: the three flag colours belong to server status and nothing else, and one blue carries every action. Everything else is grey type on black, separated by 1px rules in the surface tone. Numbers are tabular so columns line up from row to row. Corners are square everywhere, like broadcast graphics and pit boards.

The direction was chosen from a four-way moodboard on 2026-11-03 (the moodboard in the private design repository, not imported). The test it must pass: it should make you think of the Nogaro timing pylon, not a purple casino leaderboard.

**Key Characteristics:**

- Black ground, grey type, 1px rules in the surface tone; no floating cards, no shadows.
- Colour only for status (green, yellow, red flags) and actions (one blue).
- Condensed uppercase for names, codes and labels; tabular figures for every value in a column.
- Square corners on every element.
- Big numerals where a number is the answer (counters, free slots, port numbers).

## Colors

A near-black broadcast palette: two greys, one action blue, and the three race flags.

### Primary

- **Daytona Blue** (`brand`): every action and only actions. Outlined buttons, the one filled primary button per view, links, the focus ring, the impersonation banner. Taken from the blue position cells of the Daytona timing pylon.

### Neutral

- **Night Grid** (`bg`): the page background and the inside of buttons and panels. Measured from a black flap-display board.
- **Pylon Panel** (`surface`): position cells, counter labels, driver codes, and every 1px rule between rows and around panels. It is both a fill and the line colour; there is no separate border token.
- **Flap White** (`fg`): all text and icons. It is a light grey, not pure white: there is no white in the system.

### Status

- **Green Flag** (`status-running`): the running square and status word, join lines in the logs, an accessible port.
- **Yellow Flag** (`status-unknown`): the unknown square and status word, used when Docker does not answer.
- **Red Flag** (`status-error`): the error square and status word, a blocked port, the error line in the logs.

`stopped` and `not created` have no colour: a square outline in Flap White, solid for stopped, dashed for not created.

### Named Rules

**The Flag Rule.** Green, yellow and red mean server or port status and nothing else. A colour that changes per row without meaning is forbidden. The one extension is red for a failure the user must act on: an invalid field (2px red outline and red message), an error flash, a failed row action, the cause panel of a crashed server. A destructive action is never red: Delete stays Daytona Blue, because it is an action, not a status.

**The One Blue Rule.** Every interactive element is Daytona Blue; nothing that is not interactive is.

**The Red On Black Rule.** Small red text sits on Night Grid (4.93:1), never on Pylon Panel (3.84:1). On a Pylon Panel cell, red is a square or text of 18.66px bold and above.

## Typography

**Display Font:** Saira Condensed (with sans-serif fallback)
**Body Font:** Saira (with sans-serif fallback)

**Character:** Saira Condensed carries the broadcast voice: uppercase names, codes, labels and big numerals, narrow enough to fit a timing column. Saira, its normal-width sibling, carries running text and values at reading size, always with tabular figures.

### Hierarchy

- **Display** (800, 112px, 0.82): pit-board numerals where one number is the answer, such as free slots on the public Status page.
- **Headline** (700, 46px, 1): counter values (Total servers, Running, Stopped).
- **Title** (700, 27px, 1, uppercase, 0.02em): the server name in a timing row.
- **Panel title** (700, 24px, 1, uppercase, 0.03em): headings of panels (Port exposure, Logs, Server status).
- **Body** (400, 15px, 1.4, tabular figures): track names, help text, values in rows.
- **Body small** (400, 14px, 1.35, tabular figures): log lines and explanations under a port state.
- **Label** (600, 17px, 0.05em, uppercase): counter labels, status words in rows, protocol names.
- **Button** (600, 15px, 0.05em, uppercase): button labels.
- **Label small** (500, 14px, 0.08em, uppercase): table column headers, version tags.

### Named Rules

**The Tabular Rule.** Any number that sits in a column uses tabular figures (`font-variant-numeric: tabular-nums`), so slots, ports, times and percentages align from row to row.

**The Broadcast Case Rule.** Names, codes, status words, labels and buttons are uppercase Saira Condensed. Sentences (help text, log messages, banners) stay in sentence case Saira.

## Layout

The dashboard is a single timing column of rows, each 56px tall, separated by 1px Pylon Panel rules. A row is a fixed grid: position cell (52px), status square column (30px), name (flexible), track (212px), status (124px), slots right-aligned (64px). Selecting a server expands its row in place, like the onboard-camera insert of a broadcast tower: ports, CPU/RAM gauges and actions open under the name, with the position cell continuing as a Pylon Panel bar on the left.

Panels (Port exposure, Logs, Status page) sit beside or below the tower, outlined in 1px Pylon Panel, never filled. Spacing steps are 4, 8, 12, 16, 24 and 48px; inner padding of any outlined or filled block that holds text is at least 8px.

**Page frame.** A 56px app bar sits on a 1px rule at the top; banners (impersonation, Docker unreachable, restart needed) stack under it, full width. Content lives in a page column of at most 1440px, padded 24px top and 48px sides. Each page opens with a head: the title in Headline, uppercase, aligned to the bottom of a sub-line and of the page actions on the right. Flash messages sit between the head and the content.

**Forms.** Fields stack in one column with 24px between them, at most 636px wide (three track columns). Two short fields can share a row. Sections are separated by a 1px rule and 24px of air, headed by a Label. Long settings pages (Settings, Account, Help, Edit server) put a section index on the left and read top to bottom on the right. The server wizard puts the form on the left and a summary column (376px) on the right; its Back / Next bar sticks to the bottom of the viewport.

**Tables and lists.** Every list reads like the tower: rows on 1px rules, no zebra, no card per item. A Pylon Panel cell opens the row when there is an identity to show (position number, driver code, step number). Key-value lists (server config, invitation details) put the key in Label small on the left and the value on the right, one rule per pair.

### Phone (< 900px)

There is one breakpoint, at 900px. Below it:

- **Page padding** drops to 16px; page heads wrap.
- **App bar** keeps the logo and the user's driver code; the nav folds into a burger that opens a full-width list of links on rules, the current page marked by a 2px Daytona Blue bar on the left.
- **Tower** keeps four columns: position, status square, name, slots. The name drops to Label size and the track and status word move to a second line in Body small under it. CPU, track and status columns disappear.
- **Counters** shrink: values to Title size, labels to Label small.
- **Server cockpit** hides the app bar; the crumb bar becomes its top edge. Start, Stop and Restart move to a bar fixed at the bottom of the screen, 48px buttons, on a 2px Pylon Panel top rule. Ports and resources lose their panel outline and read as plain lists.
- **Wizard** keeps its stepper as six numbered cells without labels, and its Back / Next bar is fixed at the bottom of the screen with 48px buttons.
- **Forms** go to one column; access-list and config grids stack.
- Touch targets stay at least 24px tall, including text links and link buttons that have no box.

## Elevation & Depth

Flat. There are no shadows anywhere. Depth comes from two tones only: Night Grid for the ground and Pylon Panel for cells, labels and 1px rules. A panel is an outline, not a raised card.

### Named Rules

**The No Floating Card Rule.** Nothing floats. Rows, panels and banners sit on the grid, separated by rules, never lifted by a shadow, a blur or a glow.

## Motion

Motion makes the tower look live, the way a broadcast timing graphic does. It explains a change; it never decorates. There are two kinds of movement: **wipes** (`clip-path`), the way broadcast overlays come on air, and **slides** (`transform`), the way rows overtake each other. Easing is exponential ease-out (`cubic-bezier(0.16, 1, 0.3, 1)`) on the way in and ease-in on the way out. Exits run faster than entrances.

- **Overtake (signature):** when the tower re-sorts, each row slides from its old place to its new one, and the row moving up passes over the others. The position cell flips when its number changes. This only happens when the tower is calm, never under the pointer or the keyboard focus.
- **Flip:** a status that changes flips its square (scaleY from 0) and wipes its status word in. Steps of the network diagnostic and of a Docker action flip one by one as they resolve. A counter value that changes flips too.
- **In progress:** the hatch of a pending square and of skeleton rows runs sideways. It is the only motion that loops, and it stops when the work is done.
- **Page entrance (quiet):** on every page the title wipes in from the left (320ms) and the rest of the content fades in at once, without moving (200ms). No cascade: the tower on the server list is the only list that lights up row by row. Content is never hidden by CSS before it.
- **Wipes:** the row insert, the network guide, `<details>` content and any field revealed by a choice (cron schedule, Sol weather, password rules) wipe down; flash messages, row errors and new log lines wipe in from the left; menus wipe down and wipe back up when they close; dialogs open from their middle line.
- **Burger menu (phone):** the icon flips from menu to close, the panel wipes down and its links light up one after the other, 30ms apart.
- **Sequences:** tab panels and wizard steps slide in from the side they come from (24px).
- **Pages:** cross-document View Transitions. The app bar stays put, and the server name travels from its tower row to the cockpit title (`srv-name`, `srv-pos`).
- **Feedback:** controls change colour in 120ms, never instantly.

Durations: 120ms feedback, 150ms anything closing, 200ms state change, 320ms layout and sequences, 480ms maximum for an overtake (`--dur-*` in `tokens.css`).

### Named Rules

**The Live Data Rule.** A re-render is not a change. Only a real change (status, position, a newly opened insert) moves; a refresh every 5 seconds that changes nothing replays nothing.

**The Reduced Motion Rule.** Under `prefers-reduced-motion: reduce` nothing moves. Changes that carry meaning (a flip, a flash, an insert, a dialog, a new log line) still appear as a 200ms fade, and the in-progress hatch stays still. Colour transitions stay.

## Shapes

Square corners on everything (0px): buttons, cells, panels, banners, status squares, gauge segments. Status is a square, never a circle or a pill. Gauges are rows of 20 square segments (Pylon Panel off, Flap White on, 3px gaps), like the lap pills of a session history. Lines are 1px; a 2px line is reserved for the current marker (selected tab, current nav link, current step) and for the top edge of a bar fixed to the bottom of a phone screen. Radio buttons and checkboxes are squares too: an 18px Daytona Blue outline with an 8px filled square inside when checked.

### Named Rules

**The Dashed Line Rule.** A dashed 1px outline means "not there yet": a server not created, a wizard step not reached, an invited user who has not signed up, a planned counter, a slug frozen after creation. Solid means it exists. Never dash a line for decoration.

## Components

### Buttons

- **Shape:** square corners (0px), 34px tall, label in uppercase Saira Condensed with an 18px icon.
- **Secondary (default):** Night Grid fill, 1px Daytona Blue outline, Daytona Blue label. Used for Stop, Restart, Start.
- **Primary:** Daytona Blue fill, Night Grid label. One per view at most (View in the expanded row).
- **Hover:** the two variants swap. A secondary button fills with Daytona Blue and its label turns Night Grid; a primary button empties to Night Grid with a Daytona Blue label. The swap takes 120ms.
- **Focus:** a 2px Daytona Blue ring offset 2px from Night Grid, as in the current app (`assets/styles/app.css`).
- **Disabled:** Flap White label on a Pylon Panel outline, not-allowed cursor. A disabled button that blocks a task carries its reason in Body small next to it.
- **Icon button:** a 34px square with the same outline and hover as a secondary button and a 24px icon (the cockpit kebab, the password reveal).
- **Link button:** no box, Daytona Blue label, underline on hover, at least 24px tall.
- **On the impersonation banner:** transparent fill, Night Grid outline and label.
- **On a phone bottom bar:** 48px tall.

### Timing row (signature component)

- **Structure:** position cell (Pylon Panel, 24px bold numeral, zero-padded: 01, 02), status square (14px), name in Title style, track in Body, status word in Label style coloured by flag, slots as a 26px numeral with a 17px "/max".
- **Rule:** 1px Pylon Panel under every row; no row background, no zebra striping.
- **Expanded:** the row opens an insert with ports, gauges and actions; the position column continues as a solid Pylon Panel bar.
- **Hover and keyboard:** a 1px Daytona Blue outline drawn inside the row; the keyboard-active row gets the 2px focus ring, also inside. On hover the CPU gauge gives way to quick actions.
- **Loading:** skeleton rows keep the grid and fill each cell with the 45° Pylon Panel hatch; the hatch runs sideways until data arrives.
- **Row error:** a failed action opens a line under the row, the Pylon Panel bar continuing on the left and the message in red Body small.
- **Reused:** the same row grammar carries the user list (driver code as position cell), the health checks of setup and the network diagnostic (step number as position cell, status square, Label title, status word), and the track list of the wizard.

### Counters

- **Style:** a Pylon Panel label cell (Label style) joined to a value cell outlined in Pylon Panel (Headline style, right-aligned). The Running value takes Green Flag; the others stay Flap White.

### Panels

- **Style:** 1px Pylon Panel outline on Night Grid, padding 16px 20px 12px, an 18 to 24px icon before an uppercase Panel title. Inner rows separated by 1px Pylon Panel rules.
- **Port exposure:** protocol in Label style, port number at 36px bold, state as a square plus uppercase word (green Accessible, red Blocked, neutral outline Not probeable) with a Body small explanation under it.
- **Logs:** time in condensed 15px, a tag column (Join in green), the message in Body small. Only the error line takes colour: red text between two 1px rules.

### Driver codes

- **Style:** three-letter codes (MOR, BEL) in Panel title type on a 60 by 40px Pylon Panel block. They stand in for avatars: no faces are drawn.
- **Invited:** an account that has not signed up yet shows its code in a dashed Flap White outline, no fill.

### Inputs / Fields

- **Style:** 34px tall (48px on the login and invitation forms), Night Grid fill, 1px Pylon Panel outline, Flap White text, 12px side padding. Placeholders are Flap White too: the label above says what to type.
- **Label:** Label small, uppercase, 4px above the input. An optional hint or "(optional)" sits in Body small, sentence case.
- **Focus:** the outline turns Daytona Blue and the 2px focus ring appears around it.
- **Error:** a 2px Red Flag outline and the message in red Body small right under the field. The field keeps its value.
- **Select:** a Daytona Blue outlined box with a chevron, same height and type as a button, since choosing is an action.
- **Search:** an input with a magnifier icon and a keyboard hint (`/`) in a small outlined key; the whole box takes the Daytona Blue outline when focused.
- **Read-only value:** a dashed frame instead of the outline (The Dashed Line Rule), for a slug that can no longer change.
- **Command block:** a monospace command in a 1px outlined box with an outlined Copy button on the right, for terminal steps in network guides.

### Choices

- **Radio and checkbox:** 18px Daytona Blue outlined squares, filled with an 8px square when checked. The label is Body; a title inside the label is Label.
- **Segmented choice:** a row of chips around real radio inputs, joined edge to edge; the checked one fills with Daytona Blue.

### Chips (filters)

- **Style:** 34px tall, Night Grid fill, 1px Pylon Panel outline, Daytona Blue label in Button type, joined edge to edge into one bar. They scroll sideways on a phone rather than wrapping.
- **State:** the pressed filter fills with Daytona Blue and its label turns Night Grid. Hover underlines the label 4px below.

### Tags

- **Style:** Label small, uppercase, 4px 8px padding, 1px Pylon Panel outline, Flap White text, an optional 8px status square inside. Used for markers on a row (YOU, NEW, DRAFT, CHANGED), stale data, error codes and version numbers. A tag never makes its row taller.

### Navigation

- **App bar:** 56px, 1px rule under it. Logo in Title type on the left, then the nav links in Label type, Daytona Blue, 24px apart, then the user menu on the right (driver code plus name).
- **Current link:** Flap White label with a 2px Daytona Blue line under it. Hover draws the same line in Daytona Blue on any link.
- **Burger (phone):** described in Layout › Phone and Motion.
- **Crumb bar:** a back link with a 24px arrow in Label type, the freshness of the data in Body small on the right, and the kebab menu on the cockpit.
- **Tabs:** 56px tall Label tabs on a 1px rule, Daytona Blue; the selected tab turns Flap White with a 2px Daytona Blue underline. Tabs scroll sideways on a phone.
- **Stepper:** six cells on rules, each a 52px number cell plus a Label. Done steps show a check on Pylon Panel and are links back; the current step lights up its cell in Flap White with Night Grid text and a 2px Daytona Blue underline; a step visited but not yet valid keeps a solid outline, and steps not reached a dashed one, both drawn 4px inside the cell so they never double up with the cell rules.

### Menus and dialogs

- **Menu:** opens under its trigger, Night Grid with a 1px Pylon Panel outline, items in Label type, Daytona Blue, 12px 16px padding, separated by rules. Hover fills the item with Daytona Blue. The user menu opens with the account's identity in Body small above a rule.
- **Dialog:** a native modal, at most 636px wide, Night Grid with a 1px Pylon Panel outline and panel padding, the title in Panel title. Actions sit at the bottom right after a rule. The backdrop is Night Grid at 85%, a dimming, never a blur.

### Feedback

- **Flash:** a full-width line in a 1px Pylon Panel outline with the message in Body and a close icon button; an error flash takes a Red Flag outline. Flashes stack between the page head and the content.
- **Banners:** full-width bands under the app bar, at least 60px tall, separated by rules. Only the impersonation banner is filled (Daytona Blue).
- **Cause panel:** when a server has crashed, a panel outlined in Red Flag names what happened, quotes the log line between two rules in red, and lists what to do with its actions.
- **Empty state:** an outlined block with 48px of vertical air, a Panel title, one sentence and the action that fills it.
- **Freshness:** a Body small line under a live list saying how old the data is, with a small refresh button.

### Pit board (signature)

- **Style:** where one number answers the question, it is set in Display. At the end of setup an outlined block holds a row of six lit lap pills (24 by 12px, 3px gaps) above the 6/6 numeral; on the public Status page each server's free slots stand in Display at the right of its row. On a phone the numeral drops to Headline.

### Impersonation banner

- **Style:** a full-width Daytona Blue band, 60px tall, Night Grid text: driver code of the owner, "Viewing as", driver code and email of the account, and an outlined Exit impersonation button.

### Icons

- **Library:** Material Symbols, Sharp outline, weight 400 (`@iconify-json/material-symbols@1.2.97`, Apache 2.0). 16px in rows, 18 to 24px in buttons and panel titles, Flap White or Daytona Blue. The concept-to-icon list is in the moodboard of the private design repository (not imported).

## Do's and Don'ts

### Do

- **Do** keep the page Night Grid (#090909) and separate rows with 1px Pylon Panel (#242424) rules.
- **Do** give every server a numbered position cell and a square status mark at the start of its row.
- **Do** use tabular figures for every value that sits in a column.
- **Do** set names, codes, status words, labels and buttons in uppercase Saira Condensed.
- **Do** keep at least 8px of inner padding in any outlined or filled block that holds text.
- **Do** show a Daytona Blue 2px focus ring, offset 2px, on every interactive element.
- **Do** build every new list from the timing-row grammar: Pylon Panel identity cell, rules between rows, Label or Title name.
- **Do** keep every touch target at least 24px tall, and buttons in a phone bottom bar 48px.
- **Do** use a dashed outline only for something that does not exist yet (The Dashed Line Rule).

### Don't

- **Don't** use green, yellow or red for anything but status (The Flag Rule).
- **Don't** round a corner, anywhere.
- **Don't** add shadows, blur, glass or glow; nothing floats.
- **Don't** use purple backgrounds, 3D objects or gold podiums: the casino leaderboard is the anti-reference.
- **Don't** build KPI cards with area charts in pink or violet: the generic dark SaaS dashboard is the anti-reference.
- **Don't** give each row its own colour without meaning.
- **Don't** put small red text on a Pylon Panel cell (3.84:1).
- **Don't** colour a destructive action red; Delete is Daytona Blue like any action and asks for confirmation in a dialog.
- **Don't** blur the backdrop of a dialog; dim it with Night Grid at 85%.
- **Don't** add a breakpoint: the system has one, at 900px.
