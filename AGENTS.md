---
description: RivoCP architecture, versioning, webserver/Caddy parity, template integrity, and live deployment guardrails.
---

# RivoCP Workspace Rules

## 1. Semantic Versioning (`1.x.x`), Micro-Patches & Licensing (`AGPL-3.0-or-later`)
- Starting with **`v1.0.0`**, follow [docs/RELEASE_POLICY.md](docs/RELEASE_POLICY.md):
  - Deliver isolated PHP/Blade/config bugfixes (1–5 files, no DB migration / lockfile / Go binary change) as **signed Micro-Patches (`HF-YYYY-MM-DD-NN`)** in `RivoCP/registry/patches.json` pinned to immutable commit SHAs with SHA-256 checksums instead of cutting a full version tag for every fix.
  - Bundle accumulated fixes, DB migrations, dependency updates, or new features into `1.Y.Z` / `1.Y.0` GitHub Releases.
- Collect all new changes under `## [Unreleased]` in `CHANGELOG.md` after every tagged release.
- License all RivoCP repositories under **`AGPL-3.0-or-later`** and preserve the verbatim upstream ISPConfig 3 BSD-3-Clause notices in `THIRD_PARTY_NOTICES.md` for forked repos (`rivocp`, `autoinstaller`).

## 2. Modular Panel Architecture & Installed Tools
- Build new functional domains as self-contained modules under `panel/modules/<Module>/` (following `Docker`, `GitHub`, `NodeJs`, `Notifications`, `Backups`).
- **Strict Module Ownership:** Module-specific engines, tools, and web UIs (such as Database Engines & DB Management Apps) MUST live strictly inside their own module (`panel/modules/<Module>/`) so they do not exist when the module is disabled — never duplicate them in the global Module Store (`ModulesOverview`).
- Embed cross-cutting modules (such as GitHub deployment) directly inside relevant resources (Websites, Docker, Node.js, Panel Settings) instead of cluttering the main sidebar.
- **Installed Web/DB Tools for All Users:** Any installed server tool (phpMyAdmin, Adminer, SnappyMail, etc.) must be directly accessible to all authorized users — never gate them behind redundant admin-only instance tables.
- Queue all daemon operations through `DatalogService::record()` into `sys_datalog`.

## 3. End-to-End Webserver & Service Parity (NGINX / Apache2 / Caddy)
Whenever adding or modifying a webserver or core service, verify **all** layers across `rivocp`, `rivocp-agent`, and `rivocp-autoinstaller`:
1. **ACME / Auto-HTTPS Conflict Guard:** When `caddy` is active (`--use-caddy` or `server_type=caddy`), external `acme.sh` and `Certbot` MUST be disabled/skipped in the AutoInstaller, `WebHandler.provisionSSL()`, `900-letsencrypt_renew` cron, and Panel UI (`ServerForm` / `WebDomainForm`).
2. **Panel & Core App VHosts:** Ensure `:8080` (Panel v2 `/usr/local/rivocp/panel/public`), `/webmail` (`/var/lib/snappymail`), and `/phpmyadmin` (`/usr/share/phpmyadmin`) are provisioned for every supported webserver.
3. **Cross-Handler & Monitoring Parity:** Update `DockerHandler`, `NodeAppHandler`, `MailHandler` (MTA-STS), `AutoHealer` (`internal/monitor/autoheal.go`), realtime telemetry (`internal/monitor/monitor.go`), `CrowdSec` collections (`crowdsecurity/<service>`), TUI wizard (`rivocp-ai.sh`), and firewall ports (including `443/udp` for HTTP/3 QUIC).

## 4. Service Templates, Variables & Security Invariants
- Enforce **TLS 1.2 / 1.3 only** (`>=TLSv1.2`, `TLSv1.2 TLSv1.3`); never allow TLS 1.0/1.1, `DES-CBC3-SHA` (3DES/SWEET32), or obsolete PHP 5 directives (`magic_quotes_gpc`).
- Bind internal management interfaces strictly to loopback (e.g. Rspamd controller `127.0.0.1:11334`, CrowdSec LAPI `127.0.0.1:8085`).
- Keep `internal/templates/engine.go` compatible with both `<tmpl_var name='...'>` and `{tmpl_var name='...'}` and maintain full `tmplVars` parity in `WebHandler` for `conf-custom` overrides.
- After any template or variable change, run:
  - `php artisan test tests/Feature/ServiceTemplatesAndVariablesTest.php`
  - `go test -count=1 ./internal/templates ./internal/handlers`

## 5. Safe Live Deployments (`web.le-wi.xyz`)
- Always pass `-o BatchMode=yes -o ConnectTimeout=5 -o ServerAliveInterval=5 -o ServerAliveCountMax=2` to `ssh`/`scp` so remote restarts cannot hang background tasks.
- Prefer a single `tar -C ... -cf - <files> | ssh ... "tar -xf - -C ..."` stream over multiple sequential `scp` calls when deploying several panel files from Windows.
- Always delete temporary cross-compiled binaries (`rivocpd-linux-amd64`) immediately after uploading so git working trees remain clean.

## 6. Filament 5 UI, Localization & Blade Guardrails
- Always use native Filament 5 Blade components (`<x-filament::tabs>`, `<x-filament::tabs.item>`, `<x-filament::badge>`, `<x-filament::button>`, `<x-filament::section>`, `<x-filament::input.wrapper>`, `<x-filament::input>`, `<x-filament::input.select>`, `<x-filament::input.checkbox>`) instead of raw HTML inputs or uncompiled Tailwind classes (e.g. `px-3.5`, `p-3.5`, `sm:grid-cols-3`, `md:grid-cols-2`) that break in Filament's prebuilt CSS.
- **No Card-in-Card Nesting:** Livewire components mounted inside a Filament `Section` must not render an extra outer bordered card or duplicate heading.
- Never redeclare `public string $activeTab` in `Filament\Resources\Pages\ListRecords` subclasses (collides with Filament's `public ?string $activeTab = null;`); use a distinct property such as `$workspaceTab`.
- Keep all UI labels, table headers, and sidebar groups consistently localized via `RivoLang::label('DE', 'EN')` (never mix German and English titles).

## 7. Plausibility, Authorization & Web-Terminal Invariants
- **Only Offer Installed & Compatible Software:** Filter all web/proxy, HTTP/3 (`WebServerDetector::isHttp3Supported()`), backup-driver, webstats, DNS-engine, and runtime options to what is actually installed and supported on the server.
- **Domain & Role Plausibility (UI + Backend):** Gate features by module status and domain mode (e.g. no 1-Click PHP Apps on `php=no` or `routing_mode=proxy`; no Staging on `proxy` or existing staging domains; Git Auto-Deploy only with a linked `rivo_github_connections` account; never show Admin-only settings links to non-admin users). Always enforce ownership, duplicate checks, and path-traversal guards (`..`) in Livewire/backend handlers.
- **Web-SSH Terminal (`xterm.js` + Go PTY):** Bind `rivocpd`'s PTY WebSocket server to `127.0.0.1:8095` (port `8091` is reserved for Beszel Hub), use dark auto-hiding scrollbars (`overflow-y: auto`) with a full 16-color ANSI theme, and enable `dircolors` + colorized `PS1`/`ls`/`grep` in PTY sessions.
