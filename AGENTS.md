---
description: RivoCP architecture, versioning, webserver/Caddy parity, template integrity, and live deployment guardrails.
---

# RivoCP Workspace Rules

## 1. Development Versioning (`0.x.x`) & Licensing (`AGPL-3.0-or-later`)
- Keep all RivoCP repositories (`rivocp`, `agent`, `autoinstaller`, `docker`, `registry`, `website`) strictly on **`0.x.x`** during development (`0.0.1`, `0.0.2`, …).
- **Never** bump to `1.0.0` without explicit user approval.
- Collect new changes under `## [Unreleased]` in `CHANGELOG.md` after every tagged release.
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

## 6. Filament 5 UI & Blade Guardrails
- Always use native Filament 5 Blade components (`<x-filament::tabs>`, `<x-filament::tabs.item>`, `<x-filament::badge>`, `<x-filament::button>`, `<x-filament::section>`) in custom panel views instead of hand-styled buttons with uncompiled fractional Tailwind classes (e.g. `px-3.5`) that break padding in Filament's prebuilt CSS.
- Never redeclare `public string $activeTab` in `Filament\Resources\Pages\ListRecords` subclasses (collides with Filament's `public ?string $activeTab = null;`); use a distinct property such as `$workspaceTab`.
