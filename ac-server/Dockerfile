# syntax=docker/dockerfile:1
#
# Builds the Assetto Corsa dedicated server by fetching it with SteamCMD at build time, so the repo
# never ships Kunos/505's proprietary files: each image holds only what its builder's own account
# downloaded. See docs/decisions/steamcmd-ac-server-build.md for the validation history.
# AppID 302550 (Assetto Corsa Dedicated Server) rejects anonymous access ("No subscription") — a Steam
# account that owns Assetto Corsa is required, and the SteamCMD stage fails without both STEAM_USER
# and STEAM_PASSWORD. Steam Guard cannot be answered during a build, so the account must log in
# without a code prompt.
#
# Credentials are passed as BuildKit secrets, never as --build-arg — a --build-arg value gets
# substituted as literal Dockerfile/shell text, so special characters in a password (`, $, ", ...)
# can break or hijack the RUN command. Export them as env vars, then:
#   docker build -f ac-server/Dockerfile \
#     --secret id=steam_user,env=STEAM_USER --secret id=steam_password,env=STEAM_PASSWORD \
#     --build-arg BUILD_DATE="$(date -u +%Y-%m-%dT%H:%M:%SZ)" \
#     -t ac-server:latest ac-server
# `castor build` does this automatically when STEAM_USER/STEAM_PASSWORD are set in the environment,
# with --no-cache-filter steamcmd: BuildKit caches the SteamCMD layer (secrets are not part of its
# cache key), so without it a rebuild would never pick up a new dedicated-server release.
#
# acServer is a 32-bit x86 Linux binary, so the image is pinned to linux/amd64. Neither SteamCMD nor
# acServer runs under Docker Desktop's emulation on Apple Silicon (see the decision record), so the
# downloaded files sit in their own `ac-server-files` stage that a named build context can replace:
#   docker build --build-context ac-server-files=ac-server/stub \
#     --build-arg BUILD_DATE="$(date -u +%Y-%m-%dT%H:%M:%SZ)" -t ac-server:latest ac-server
# swaps in a placeholder acServer and skips SteamCMD entirely. `castor build` does this on arm64 hosts
# or without Steam credentials, and CI always does it (it holds no Steam credentials).
#
# This image only ever contains the dedicated-server files, never game content: base tracks/cars
# require Assetto Corsa ownership too, separately from the server binary, and cannot be baked in for
# the same legal reason. Content is mounted at container runtime instead, from an operator-managed
# host directory (`AC_CONTENT_DIR`, see `castor content:seed` and `AcContentServiceInterface`) — this
# Dockerfile has no COPY/RUN step for it and never will.
FROM --platform=linux/amd64 debian:bookworm-slim AS steamcmd

# SteamCMD is a 32-bit x86 binary and needs the i386 runtime libraries.
RUN dpkg --add-architecture i386 \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        lib32gcc-s1 \
        lib32stdc++6 \
        zlib1g:i386 \
    && rm -rf /var/lib/apt/lists/*

# SteamCMD is pulled from Valve's CDN at build time — never committed.
RUN mkdir -p /steamcmd \
    && curl -sqL "https://steamcdn-a.akamaihd.net/client/installer/steamcmd_linux.tar.gz" \
       | tar zxf - -C /steamcmd

WORKDIR /ac-server

# Anonymous access to AppID 302550 is confirmed rejected ("No subscription"), so an account that owns
# Assetto Corsa is required and both secrets are mandatory. Credentials are read from BuildKit secret
# mounts (files, not Dockerfile ARG/ENV substitution) so raw password bytes are never spliced into a
# shell command string or written to a layer, and special shell characters in the password can't be
# reinterpreted by /bin/sh. SteamCMD may still keep its own login session under its config dir: that
# stays in this stage's layer in the local build cache, never in the final image, which only copies
# the server files out of it.
#
# No platform override (@sSteamCmdForcePlatformType) is set: this runs on a genuine Linux host (the
# container itself), which auto-selects the matching platform. AppID 302550's depot bundles both the
# native Linux acServer (ELF, statically-linked Go binary) and Windows-only files together regardless
# of platform — confirmed by inspecting a real download — so the plain Linux default is enough.
RUN --mount=type=secret,id=steam_user,required=true \
    --mount=type=secret,id=steam_password,required=true \
    /steamcmd/steamcmd.sh \
        +force_install_dir /ac-server \
        +login "$(cat /run/secrets/steam_user)" "$(cat /run/secrets/steam_password)" \
        +app_update 302550 validate \
        +quit

# Keep what acServer uses at runtime (the binary, system/, blacklist.txt, logs/, results/, setups/).
# Drop the Windows-only server and manager files, SteamCMD's install manifest, the sample cfg/ and
# presets/, and the depot's content/: DockerService mounts each server's cfg and the operator's
# content dir over those paths, so shipping them would only add dead weight.
RUN rm -rf acServer.exe acServer.bat acServerManager.exe acServerManager.pdb manager presets steamapps cfg content

# The dedicated-server files alone, at the root of an empty stage, so a named build context with the
# same layout (ac-server/stub) can stand in for them.
FROM scratch AS ac-server-files
COPY --from=steamcmd /ac-server/ /

FROM --platform=linux/amd64 debian:bookworm-slim

# The 32-bit Linux acServer needs the i386 runtime libraries.
RUN dpkg --add-architecture i386 \
    && apt-get update \
    && apt-get install -y --no-install-recommends \
        lib32gcc-s1 \
        lib32stdc++6 \
        zlib1g:i386 \
    && rm -rf /var/lib/apt/lists/*

# Build timestamp (RFC 3339) for the setup health checks (#194) and Settings › About (#189) to show.
# Required: an image without it would report an empty build date.
ARG BUILD_DATE
RUN test -n "${BUILD_DATE}" || { echo "ac-server: pass --build-arg BUILD_DATE=<RFC 3339 timestamp>" >&2; exit 1; }
LABEL org.opencontainers.image.created="${BUILD_DATE}"

WORKDIR /ac-server

COPY --from=ac-server-files / ./
COPY entrypoint.sh ./entrypoint.sh
# chmod fails, and so does the build, when the download produced no acServer.
RUN chmod +x ./entrypoint.sh ./acServer

# DockerService binds each server's cfg read-only here, matching acServer's working directory, and the
# operator's content dir (AC_CONTENT_HOST_DIR) read-only at /ac-server/content.
VOLUME ["/ac-server/cfg"]

EXPOSE 9600/tcp 9600/udp 8081/tcp

ENTRYPOINT ["./entrypoint.sh"]
