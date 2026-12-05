# Legal ac-server image build via SteamCMD

- Status: Accepted (Phases 1–3 done; real-account build validated on
  2026-12-05 on real amd64 hardware, which needed a platform override,
  see "Real amd64 validation")
- Date: 2026-09-11
- Issue: [#82](https://github.com/pitlane-studios/pitlane/issues/82)
- Depends on: [#81](https://github.com/pitlane-studios/pitlane/issues/81)
  (draft `ac-server/Dockerfile.steamcmd`)

## Context

`ac-server:latest` builds today from `ac-server/Dockerfile`, which
expects the user to hand-drop proprietary Assetto Corsa dedicated-server
files (`acServer`, `system/`, `content/`) into `ac-server/` (gitignored).
We cannot ship those files, and manual copying is friction for anyone
bootstrapping the project.

A draft `ac-server/Dockerfile.steamcmd` already exists (added in #81):
fetches AppID `302550` via SteamCMD at build time, anonymous login with
`STEAM_USER`/`STEAM_PASSWORD` build-arg fallback. It is **not** wired
into `castor build` (`castor.php:36-51`), which still gates the
bring-your-own-files build behind `is_file('ac-server/acServer')`.

Two assumptions in the draft are unverified and block adoption:

1. Whether AppID 302550 is downloadable **anonymously**, or requires an
   account that owns Assetto Corsa.
2. Whether 302550 delivers the **native Linux** `acServer` binary this
   image expects, or only `acServer.exe` (a known Steam reference forces
   the Windows platform type for this AppID).

SteamCMD itself is 32-bit x86, so validation must run on a genuine
**amd64 Linux** host — Apple Silicon under QEMU emulation is known to
segfault it.

## Plan

### Phase 1 — Validate (amd64 Linux host required)

**Attempted on 2026-09-11 from an arm64 host (Docker Desktop, QEMU
`--platform linux/amd64` emulation):** `steamcmd.sh +login anonymous
+force_install_dir /ac-server +app_update 302550 validate +quit` aborts
before reaching Steam:

```text
Unable to determine CPU Frequency. Try defining CPU_MHZ.
Exiting on SPEW_ABORT
```

SteamCMD's bootstrapper reads `cpu MHz` from `/proc/cpuinfo`, which
QEMU's emulated CPU doesn't populate — so this is an emulation artifact,
not evidence against anonymous access or the Linux binary. It reproduces
the segfault-class risk the issue already called out for Apple Silicon
and confirms this repo's dev machines (arm64) cannot run Phase 1
locally. Real validation needs either genuine amd64 hardware, a cloud
amd64 VM, or a real-amd64 CI runner (e.g. GitHub Actions
`ubuntu-latest`) — not Docker Desktop's QEMU emulation on Apple Silicon.
Docker Desktop's Rosetta-based amd64 emulation (Settings → General →
"Use Rosetta for x86/amd64 emulation") is reported by other SteamCMD
users to avoid this specific abort by preserving real CPU identification
through the translation layer, unlike QEMU — worth a quick retry there
before reaching for a separate host, but still not a substitute for the
real-hardware/CI confirmation below since Rosetta itself is another
translation layer.

**Confirmed on real amd64 CI (GitHub Actions `ubuntu-latest`, via a
throwaway `.github/workflows/steamcmd-validate.yml`, since removed),
2026-09-11:**

- **Bug found and fixed:** the draft ran `+login` before
  `+force_install_dir`. SteamCMD requires the reverse order — logging in
  first produced `Please use force_install_dir before logon!` and
  `ERROR! Failed to install app '302550' (Missing configuration)`.
  Fixed in the `Dockerfile.steamcmd` draft, since renamed
  `ac-server/Dockerfile` (force_install_dir now precedes login).
- **UNVERIFIED #1 resolved — anonymous access is REJECTED.** With the
  argument order fixed, anonymous login itself succeeds ("Connecting
  anonymously to Steam Public... OK", "Waiting for user info... OK"),
  but app install then fails: `ERROR! Failed to install app '302550'
  (No subscription)`. AppID 302550 requires a Steam account that owns
  Assetto Corsa — the account-fallback path in the Dockerfile
  (`STEAM_USER`/`STEAM_PASSWORD` build args) is **not optional**, it's
  required for every build.
- **UNVERIFIED #2 still open** — never reached `app_update` far enough
  to see which binary lands, since no subscription blocks the download
  before any files are fetched. Needs a real build with an
  account-owned login to answer.
- **Switched validation channel from CI to local, 2026-09-28.** Rather
  than putting a personal Steam account's password into GitHub Actions
  secrets, attempted this step on a local machine with Rosetta-based
  amd64 emulation enabled (Docker Desktop → Settings → General → "Use
  Rosetta for x86/amd64 emulation"), on the theory it might avoid the
  QEMU CPU-frequency abort seen earlier on this same arm64 host. The
  throwaway GitHub Actions workflow used for the anonymous-access test
  has been removed; it did its job (found the argument-order bug,
  confirmed anonymous access is rejected) and isn't needed for the
  account-owned test.
- **Rosetta doesn't fix the abort, and the next layer down is a real
  segfault, not a config problem.** With Rosetta emulation confirmed
  enabled in Docker Desktop, a login attempt still hit `Unable to
  determine CPU Frequency. Try defining CPU_MHZ. / Exiting on
  SPEW_ABORT`. `/proc/cpuinfo` inside the emulated container does
  contain a `cpu MHz` field (checked directly), so this isn't the usual
  "field missing" cause — steamclient does its own runtime frequency
  calibration (rdtsc-based) separately from reading that file, and that
  calibration fails under this emulation. The error message's own
  suggestion — setting the `CPU_MHZ` env var — does get past this
  specific abort (`docker run -e CPU_MHZ=2500 ...`). But immediately
  after, loading `libsteam_api` **segfaults** (`Segmentation fault`,
  exit 139), which is exactly the failure mode the issue already named
  ("SteamCMD is 32-bit x86; segfaults under Apple-Silicon emulation").
  That's a genuine binary-compatibility crash in translated 32-bit x86
  code, not something a further env var or setting is likely to route
  around. This settles it: this Mac cannot run the 32-bit x86 SteamCMD
  binary under Docker Desktop, in either its default QEMU mode or with
  Rosetta enabled. Finishing Phase 1 (which binary AppID 302550
  delivers to an owning account) needs genuine amd64 hardware — a real
  Linux box, a cloud VM the account owner controls directly, or CI
  (accepting the credentials-in-CI tradeoff this switch was trying to
  avoid).
- **Also found:** passing `STEAM_PASSWORD` via `--build-arg` is unsafe
  beyond "don't commit it" — Dockerfile `ARG` substitution splices the
  raw value as literal text into the `RUN` instruction before `/bin/sh`
  parses it, so shell-special characters in the password can break or
  hijack the command. Fixed in the draft by reading
  credentials from `--mount=type=secret` files instead (see the file
  for the exact mechanism) — keep that fix regardless of which host
  ends up running Phase 1.
- **Also found, under emulation:** `docker build`'s log didn't
  reliably show SteamCMD's own output (steamcmd writes progress with
  `\r`, not `\n`; BuildKit's line-buffered log can drop everything
  written before a process exits quickly), even with
  `--progress=plain`. **Amended 2026-12-05:** on real amd64 with plain
  progress (non-TTY) the log showed every SteamCMD line, so this is not
  a general limitation (see "Real amd64 validation"). For interactive
  debugging of a login/Guard-code flow, `docker run -it` into a plain
  container and running `steamcmd.sh` directly is still the way to
  answer a prompt.
- **Phase 1 side-channel result, 2026-09-28** (originally framed as
  "RESOLVED"; its no-override conclusion was **superseded on
  2026-12-05**, see "Real amd64 validation"), via a side channel that needed
  neither Docker nor Linux emulation: **macOS-native SteamCMD**
  (`brew install --cask steamcmd`) can download files for any platform
  without running them, so it was used purely to inspect what AppID
  302550 delivers — no need to execute the downloaded binary on this
  Mac at all.
  - `@sSteamCmdForcePlatformType linux` was rejected outright
    (`ERROR! Failed to install app '302550' (Invalid platform)`) — this
    looks like a macOS-hosted-steamcmd-specific restriction on forcing
    a foreign platform, not evidence the app lacks a Linux depot (the
    real amd64 CI run earlier used no override at all, on a genuine
    Linux host, and got past this stage cleanly to the "No subscription"
    error — no "Invalid platform" there). **Superseded 2026-12-05:**
    that reading was wrong. 302550 has no Linux platform entry, and the
    CI run only looked clean because "No subscription" is checked
    first.
  - `@sSteamCmdForcePlatformType windows` succeeded, and the downloaded
    tree contained **both** `acServer.exe` (confirmed `PE32 executable
    ... Intel 80386, for MS Windows`) **and** a plain `acServer`
    (confirmed `ELF 32-bit LSB executable, Intel 80386, ... statically
    linked`, built with Go). The depot bundles both platforms' binaries
    together rather than gating them behind the platform flag.
  - ~~**Conclusion: no platform override is needed in
    `Dockerfile.steamcmd` at all.** It runs on a genuine Linux host
    (the container itself), which auto-selects the matching platform by
    default.~~ **Superseded, 2026-12-05: wrong.** The real-CI run never
    reached the platform check (it stopped at "No subscription", which
    comes first). On real amd64 with an owning account the build fails
    with `Invalid platform` until `+@sSteamCmdForcePlatformType windows`
    is added. The bundle itself was as predicted: the Linux `acServer`
    is in the Windows depot. See "Real amd64 validation".
  - Being a statically-linked Go binary also means the Dockerfile's
    `lib32gcc-s1`/`lib32stdc++6` runtime packages, needed for the
    *old* handwritten `acServer` this repo previously used, may be
    unnecessary for this one. **Confirmed 2026-12-05 and dropped from
    the runtime stage** (the SteamCMD stage keeps them, SteamCMD itself
    is 32-bit).
  - The downloaded tree also carries Windows-only files
    (`acServer.exe`, `acServerManager.exe`, `.pdb`, `.bat`) alongside
    the Linux ones — Phase 2 should prune those from the final image
    rather than ship dead weight.

1. *Historical: the draft file is gone; the current command is in the
   `ac-server/Dockerfile` header.* With an account that owns Assetto
   Corsa, build `ac-server/Dockerfile.steamcmd` locally, passing
   credentials as
   **BuildKit secrets**, not `--build-arg`:

   ```bash
   read -s STEAM_USER; echo
   read -s STEAM_PASSWORD; echo
   export STEAM_USER STEAM_PASSWORD
   docker build -f ac-server/Dockerfile.steamcmd \
     --secret id=steam_user,env=STEAM_USER \
     --secret id=steam_password,env=STEAM_PASSWORD \
     -t ac-server:steamcmd-test ac-server
   ```

   **Do not use `--build-arg` for the password.** A first attempt with
   `--build-arg STEAM_PASSWORD=...` broke the build for a password
   containing shell-special characters: Dockerfile `ARG` substitution
   splices the raw value as literal text into the `RUN` instruction's
   shell command *before* `/bin/sh` runs it, so characters like `` ` ``,
   `$`, or `"` in the password get reinterpreted as shell syntax rather
   than passed through as data — a shell-injection-shaped bug, not just
   a cosmetic quoting issue. `Dockerfile.steamcmd` now reads credentials
   from `--mount=type=secret` files instead, which never touch
   Dockerfile-processed shell text.
2. ~~Record the outcome~~ **Done — anonymous login is refused** (see
   findings above). Keep the secret mounts; the Dockerfile header and
   `AGENTS.md` should say a Steam account owning AC is required, and
   how to pass it (`--secret`, never a committed value).
3. ~~Inspect the installed tree~~ **Done — native `acServer` (ELF
   32-bit) is present**, confirmed via the macOS-native-SteamCMD
   side-channel test above. Proceed to Phase 2 as planned; the
   Windows-only-binary contingency below does not apply.

### Phase 2 — Wire into the project — **done, 2026-09-28**

1. ~~Replace `ac-server/Dockerfile`~~ Done: `git mv
   Dockerfile.steamcmd Dockerfile`, old bring-your-own-files Dockerfile
   removed. Also added a `RUN rm` step to drop the Windows-only files
   the depot bundles alongside the Linux binary. On 2026-12-05 it grew
   to drop everything a game container does not run from the image:
   `manager/`, `presets/`, `steamapps/`, and the depot's sample `cfg/`
   and `content/` (~20 Kunos tracks plus cars, server side), which the
   `cfg` and content bind mounts hide anyway. The image keeps
   `acServer`, `system/`, `blacklist.txt`, `logs/`, `results/` and
   `setups/`.
2. ~~Update `ac-server/entrypoint.sh`~~ Not needed — `acServer` lands at
   the same path/name/case the existing `entrypoint.sh` already expects.
3. ~~In `castor.php`'s `build()`~~ Done: dropped the
   `is_file('ac-server/acServer')` guard; `build()` now always builds
   `ac-server:latest`, adding `--secret id=steam_user,env=STEAM_USER`
   and `--secret id=steam_password,env=STEAM_PASSWORD` (never
   `--build-arg`, never hardcoded). Since 2026-12-05 both secrets are
   required, the Dockerfile's anonymous-login branch is gone, and
   `build()` falls back to the placeholder image when either is
   missing or empty (see the Apple Silicon section below).
4. ~~Remove the stale `Dockerfile.steamcmd` draft comments~~ Done —
   header now describes the shipped mechanism, not a draft.
5. ~~Update `AGENTS.md`~~ Nothing there described the manual file-drop
   step at the time. Phase 3 and the placeholder image later added the
   binary/content split and the stub to it.

### Phase 3 — Content directory (tracks/cars)

1. ~~Base game content (tracks, cars) still requires ownership
   separately from the dedicated-server binary~~ Done, 2026-12-05 —
   content stays out of the image, keeping it legally distributable
   even if a user's mounted content is not. `DockerService` binds the
   operator's content directory read-only at `/ac-server/content` in
   every game container. Like `AC_SERVERS_HOST_DIR`, the bind source is
   resolved by the daemon on the host, so it comes from a new
   `AC_CONTENT_HOST_DIR` (the host-absolute twin of `AC_CONTENT_DIR`,
   overridden in `compose.yaml`). Split documented in the Dockerfile
   header and `AGENTS.md`.
2. The runtime image sets `org.opencontainers.image.created` from a
   required `BUILD_DATE` build argument: the build fails without it.
   `castor build` and the CI job fill it in. It is there for the
   setup health checks (#194) and Settings › About (#189) to show,
   once they exist.

### Apple Silicon and CI: placeholder acServer — 2026-12-05

Running the downloaded `acServer` (from the macOS-native SteamCMD side
channel above) in a `--platform linux/amd64` container on the arm64 dev
Mac fails straight away:

```text
runtime: failed to create new OS thread (have 2 already; errno=22)
fatal error: newosproc
```

It is an old Go `linux/386` runtime, and Docker Desktop's user-mode
emulation rejects its thread creation. Rosetta only translates x86_64,
so it cannot help a 32-bit binary. Neither SteamCMD nor `acServer`
runs on that host, so building the real image there is pointless.

The Dockerfile therefore keeps the downloaded files in their own
`ac-server-files` stage. A BuildKit named context with the same name
replaces that stage, and the SteamCMD stage then never runs (checked
with a throwaway build):

```text
docker build --build-context ac-server-files=ac-server/stub \
  --build-arg BUILD_DATE="$(date -u +%Y-%m-%dT%H:%M:%SZ)" \
  -t ac-server:latest ac-server
```

`ac-server/stub/acServer` is a shell placeholder. It logs one line,
stays up like a server, and exits on `SIGTERM`, so Pitlane's start,
stop, restart and logs flows work end to end without a game server.

- `castor build` uses the placeholder on arm64 hosts and whenever
  `STEAM_USER` or `STEAM_PASSWORD` is unset or empty, with a warning.
- The `Docker` workflow builds the placeholder image on pushes to
  `main` and on pull requests touching `ac-server/` or the workflow; on
  other pull requests the job is skipped, which still satisfies its
  required check. Steam credentials never go to GitHub, so CI cannot
  run the SteamCMD stage:
  the real build is checked by hand with `castor build` on an amd64
  host, with an owning account's credentials (done 2026-12-05, see
  "Real amd64 validation").
- Running the real server on a Mac needs full-system x86 emulation
  (e.g. Colima `--arch x86_64`, untested) or a remote amd64 Docker host.

### Real amd64 validation — 2026-12-05

The real SteamCMD build was run on genuine amd64 hardware (Windows 10
tower, Docker Desktop 4.101.0 with the WSL2 backend, Ubuntu 26.04 WSL
distro, x86_64) with a Steam account that owns Assetto Corsa.

1. **The Dockerfile from #305 (no platform override) fails.** Login
   works. The account is protected by a Steam Guard mobile
   authenticator: SteamCMD printed `This account is protected by a
   Steam Guard mobile authenticator`, then `Waiting for confirmation...`
   until the owner approved the sign-in in the Steam mobile app, then
   `Waiting for user info...OK`. The install then failed (steamcmd exit
   code 8):

   ```text
   ERROR! Failed to install app '302550' (Invalid platform)
   ```

2. **Forcing the platform fixes it.** Adding
   `+@sSteamCmdForcePlatformType windows` before
   `+force_install_dir /ac-server` gives:

   ```text
   Success! App '302550' fully installed.
   ```

   The resulting image holds the native `acServer` (5,650,235 bytes,
   first bytes `7f 45 4c 46`, ELF32, i386), plus `system/`,
   `blacklist.txt`, `logs/`, `results/` and `setups/`. It holds none of
   `content/`, `steamapps/`, `manager/` or `presets/`. The
   `org.opencontainers.image.created` label was set (RFC 3339).
3. **Why.** AppID 302550 only has a Windows platform entry on Steam.
   Its Windows depot carries the Linux ELF `acServer` too, which is why
   the macOS-native run with `windows` forced found both binaries. The
   earlier anonymous CI run never reached the platform check: it
   stopped at `No subscription`, which comes first. So "no platform
   override is needed" was wrong, and a Linux host does not
   auto-select a matching platform for this app.
4. **Real content mounts and runs.** A server started from Pitlane,
   with real content copied into `AC_CONTENT_DIR` (track `magione`, car
   `abarth500`, weather `3_clear`), loaded the track from the read-only
   mount. The log showed:

   ```text
   Assetto Corsa Dedicated Server v1.15
   TRACK=magione
   CHECKSUM: content/tracks/magione/data/surfaces.ini=…
   Starting TCP listener at port 9600
   Starting HTTP server on port 9608
   ```

   `/INFO` returned JSON naming magione, and an Assetto Corsa client
   (Content Manager) joined over LAN and drove. `docker stop` took
   about 0.5 s: `acServer` exits on `SIGTERM` (exit code 2).
5. **The runtime stage needs no i386 packages.** `ldd /ac-server/acServer`
   prints `not a dynamic executable`. Copied into a bare
   `debian:bookworm-slim` with no `/lib32` and no lib32/i386 packages,
   the binary started, loaded magione and opened TCP/HTTP. The
   Dockerfile drops them from the runtime stage; the SteamCMD stage
   keeps them.
6. **BuildKit showed all SteamCMD output.** With `castor setup` output
   piped through `tee` (non-TTY, so plain progress), the log held every
   SteamCMD line: the Guard wait, the error and the success. The
   earlier "log doesn't reliably show SteamCMD's output" finding was an
   emulation artifact.

**Steam Guard.** A build cannot answer a prompt for an emailed Steam
Guard code. A mobile-authenticator confirmation does work: approve the
sign-in in the Steam app while the build waits. Every build asks again,
since `--no-cache-filter steamcmd` reruns the stage.

### Contingency: Windows-only binary

If Phase 1 shows 302550 only ships `acServer.exe`:

- Base image needs Wine (or a Windows container, out of scope for a
  Linux Docker host), which is a materially bigger change than swapping
  a `COPY` for a `RUN steamcmd`.
- Before committing to Wine, check whether `+@sSteamCmdForcePlatformType
  linux` (rather than the `windows` override the known reference uses)
  yields a native binary — some AppIDs publish both platforms.
- If Wine is unavoidable, this becomes its own follow-up issue/ADR
  rather than folding into this one — the risk profile (running a
  Windows binary under Wine, inside a container that already runs with
  Docker-socket-adjacent privilege per `security.md`) deserves its own
  review.

## Verification

- Run and passed 2026-12-05 (with the platform fix): `castor build`,
  with an owning account's `STEAM_USER` and `STEAM_PASSWORD` on an
  amd64 host, succeeds from a clean clone with nothing manually placed
  in `ac-server/`. A Steam Guard mobile confirmation has to be
  approved during the build.
- `castor build` no longer prints the "Skipping ac-server:latest build"
  warning and does not require any file present in `ac-server/`.
- On an arm64 host, `castor build` produces the placeholder image, and
  a server started from Pitlane logs the placeholder line and stops
  without waiting out the `docker stop` timeout.
- Run and passed 2026-12-05: on an amd64 host with the real image, a
  server whose track is in `AC_CONTENT_DIR` starts and loads it from
  the mounted directory (`magione`, joined by a client over LAN).
- `DockerService` tests exercise the Docker Engine API, not the
  Dockerfile. Only the container create payload changed (the content
  bind, Phase 3), and `DockerServiceTest` asserts it.

## Consequences

Positive:

- The repo carries no proprietary Kunos/505 files, and an image only
  holds the server files its builder's own account downloaded;
  onboarding drops the manual copy step entirely.
- `castor setup` / `castor build` work out of the box on a supported
  host.

Negative / trade-offs:

- Build now depends on Valve's CDN and Steam infrastructure being
  reachable at build time (no more fully offline builds).
- An AC-owning Steam account is required: contributors without one,
  and arm64 hosts, only get the placeholder image.
- Adds build time (SteamCMD download + app validate) to every
  `castor build`. BuildKit would otherwise cache the SteamCMD layer
  forever, since secrets are not part of its cache key, so `castor
  build` passes `--no-cache-filter steamcmd` to pick up new
  dedicated-server releases.
