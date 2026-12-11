<div align="center">
  <img src=".github/assets/social-banner.png" alt="RivoCP Banner" width="100%" />

  # RivoCP

  **Modern, Modular Multi-Server Linux Hosting Control Panel (Laravel 13 + Filament 5 + Go `rivocpd` Daemon + OpenAPI 3.1) — `v0.0.2` Beta**

  [![Code Quality](https://github.com/RivoCP/rivocp/actions/workflows/quality.yml/badge.svg)](https://github.com/RivoCP/rivocp/actions/workflows/quality.yml)
  [![Security Scanning](https://github.com/RivoCP/rivocp/actions/workflows/security.yml/badge.svg)](https://github.com/RivoCP/rivocp/actions/workflows/security.yml)
  [![Release](https://github.com/RivoCP/rivocp/actions/workflows/release.yml/badge.svg)](https://github.com/RivoCP/rivocp/actions/workflows/release.yml)
  [![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/RivoCP/rivocp/badge)](https://scorecard.dev/viewer/?uri=github.com/RivoCP/rivocp)
  [![GitHub Release](https://img.shields.io/github/v/release/RivoCP/rivocp?include_prereleases&label=Version&color=brightgreen&logo=github)](https://github.com/RivoCP/rivocp/releases/latest)
  [![PHP](https://img.shields.io/badge/PHP-8.2%20%7C%208.3%20%7C%208.4%20%7C%208.5-777bb4?logo=php&logoColor=white)](#-supported-php-versions)
  [![License](https://img.shields.io/badge/License-AGPL--3.0-blue.svg)](LICENSE)
  [![Support](https://img.shields.io/badge/Support-donate.goover.dev-ff69b4?logo=ko-fi&logoColor=white)](https://donate.goover.dev)
</div>

---

## ✨ Overview

**RivoCP** is a modern, modular, GitHub-first **Linux Hosting Control Panel** powered by **Laravel 13 + Filament 5 + OpenAPI 3.1** and a zero-dependency **Go 1.27 2-lane provisioning & monitoring daemon (`rivocpd`)**, focused on multi-server modularity, security hardening, zero-config automation, 100 % GDPR/DSGVO self-hosting, and modern CI/CD.

### 🚀 Key Improvements vs. Legacy ISPConfig 3

| Area | Legacy Architecture | RivoCP Modernization |
| --- | --- | --- |
| **Provisioning Daemon** | Single-threaded PHP `server.php` / `cron.php` (60 s cron polling) | **100 % native Go `rivocpd`** (`7.2 MB` static binary, 3 s realtime polling, 2-lane Fast-Lane + 3-Goroutine Async Pool, deduplicated `ReloadQueue`, native Auto-Heal, `execsafe` allowlist) |
| **Control Panel UI** | Legacy PHP templates, 50+ scattered menu items | **Laravel 13 + Filament 5** with 3 self-hosted Tailwind v4 themes (**RivoCP Cloud**, **Nord Arctic**, **Shadcn Minimal**), streamlined **6-group sidebar**, live topbar **Pending-Jobs circle indicator**, **Client/Reseller Quota Dashboard**, and vertical-tabbed workspaces |
| **Website Management** | Separate menus for Websites, DBs, FTP, DNS, SSL | Unified **Website Manager** with vertical tabs (**Domain & PHP**, **SSL & Let's Encrypt**, **Proxy & Optionen**, **Weiterleitung & Stats**, **NGINX / Apache2 Config**, **Datenbanken**, **FTP-Zugänge**, **DNS**, **Logs**, **Backups**, **Apps (1-Klick)**, **Git-Deploy**), live PHP version / SSL expiry badges, and **Brotli + HTTP/2 + HTTP/3 QUIC** |
| **DNS Management** | Local BIND9 only, manual record editing | **Two-Track DNS Mode (`DnsModeResolver`)**: pure **Cloudflare Two-Way Sync** (managed server domains, Proxy toggle, Cloudflare Turnstile auto-provisioning) OR full **Local BIND9** self-management, plus **2-step Inspect-then-Confirm DNS Audit & 1-Click Duplicate Cleanup** |
| **Mail & Rspamd** | Separate Mailboxes, Forwards, DKIM, Spamfilter pages | Unified **Mail Domain Workspace**: live **Mail-DNS overview**, **Postfächer** (visual quota bars, 1-click Webmail SSO, Autoresponder, visual Sieve builder, App Passwords with revocation, IMAP migration), **Catch-All Wizard**, **DKIM/ARC/DANE/MTA-STS/DMARC + RUA Analytics**, **Domain-Scoped Rspamd**, **GoBD Archiving**, **Logs & Queue**, plus **Autoconfig / Autodiscover / Apple `.mobileconfig`** |
| **Docker, Node.js & Git** | Not available | Modular **`RivoCP\Docker`** (7-tab workspace, **14 1-click app templates** with auto-secrets & conflict-free ports, live container logs/exec, **1-click rollback**, container crons, S3/R2 backups), modular **`RivoCP\NodeJs`**, and modular **`RivoCP\GitHub`** (encrypted PAT sync, 1-click webhooks, RSA-4096 SSH deploy keys) |
| **Databases & WebFTP** | Legacy SQL-only tables | Unified **Multi-Engine Database Manager** (MariaDB, MySQL, PostgreSQL, Valkey, Redis, Dragonfly, KeyDB, MongoDB), direct **phpMyAdmin** & installed DB Web UIs for all users, and per-user chrooted **WebFTP (FileGator v8)** with 1-click SSO |
| **Security, Alerts & Backups** | Monit + manual checks, external CDN assets | **Security Audit Suite** (Lynis, Trivy, testssl.sh & Mail-Audit), **CrowdSec IPS + 180+ Hub Collections**, UFW Firewall, **Beszel Zero-Login SSO Live-Monitoring**, modular **`RivoCP\Notifications`** (Email, Discord, Telegram, Gotify, Webhooks), modular **`RivoCP\Backups`** (Local, S3, Cloudflare R2, SFTP), and **100 % DSGVO/GDPR Zero-External-CDN** |
| **API & Test Matrix** | Legacy SOAP/JSON remoting (`32,990` lines) | Native **OpenAPI 3.1 REST API** with Sanctum Bearer auth, **14 self-contained service modules**, and an **8-distro Multi-OS Docker Test Matrix** (Debian 12/13/Testing, Ubuntu 22.04/24.04/26.04, EL 9/10) + AutoInstaller Stress Test Suite |

### Core Capabilities
- Manage single servers, multiserver setups, mirrored clusters, and live node migrations from one control panel
- Webserver management (Apache2, NGINX, NGINX→Apache2 Reverse Proxy, App Proxy, HTTP/3 QUIC, ModSecurity + OWASP CRS, zero-config multi-PHP-FPM)
- Mailserver management (Postfix, Dovecot + Sieve + Zlib, Rspamd, Auto-DKIM, Allowed Senders, Hardening Policies)
- DNS server management (BIND9, PowerDNS, Cloudflare API, `SVCB`/`HTTPS`/`OPENPGPKEY`/`TLSA`)
- Database management (MariaDB/MySQL, PostgreSQL, Valkey/Redis, MongoDB) & **phpMyAdmin** module with HMAC-SHA256 1-click SSO
- **File Manager (FileGator v8)** module with per-website chroot isolation, HMAC-SHA256 1-click SSO & upload hardening
- **RivoCP Extension Store** for installing, enabling, disabling & uninstalling modular services and server add-ons per cluster node
- Remote BorgBackup / S3 / SFTP offsite targets with InnoDB `--single-transaction` & GFS retention
- Let's Encrypt & Multi-ACME automation (`acme.sh` & `certbot`, HTTP-01 & DNS-01)
- Role-based access: Administrator, Reseller, Client, TOTP/Email 2FA, and CLI single-use login links (`php artisan rivocp:user-login`)

---

## 🖥️ Supported Stack

### Supported Daemons
- **HTTP:** Apache2 and NGINX
- **HTTP Stats:** GoAccess and AWStats
- **TLS / ACME:** `acme.sh` and `certbot`
- **SMTP:** Postfix
- **POP3 / IMAP / Filter:** Dovecot + Sieve
- **Firewall:** UFW
- **Spamfilter:** Rspamd
- **FTP:** PureFTPD
- **DNS:** BIND9 and PowerDNS
- **Database:** MariaDB and MySQL

### Supported Operating Systems (Active / Non-EOL only)
- Debian 12 – 13 (and Testing)
- Ubuntu 22.04 LTS – 26.04 LTS
- AlmaLinux 8 – 10
- Rocky Linux 8 – 10

### Supported PHP Versions
Multiple PHP versions are supported on the same server for hosted websites. For the control panel itself, **PHP 8.5** is the default target (**PHP 8.1 – 8.5** are tested in GitHub Actions).

---

## 🧹 Legacy Cleanup & Code Reduction

This fork continuously strips obsolete, unmaintained subsystems to keep the codebase lean, secure, and maintainable:

| Round | Removed Legacy Subsystems | Files Removed | Lines Removed |
| :---: | --- | ---: | ---: |
| **1** | VM / OpenVZ, APS Installer & Crawler, HHVM, PHPIDS, SimplePie 1.2.1-dev, dead JS assets | 606 | −44,496 |
| **2** | XMPP / Metronome, Mailman 2, Courier-IMAP & Maildrop, Bastille Firewall, Webalizer / AWffull | 260 | −13,371 |
| **3** | Amavis / Amavisd-new (standardized on Rspamd) | 14 | −3,008 |
| **4** | EOL Distros (Debian 4–11, Ubuntu 16–20, CentOS 5/7, Fedora 9/32/33, OpenSUSE 11, Gentoo) & MyDNS | 41 | −10,865 |
| **5** | Legacy SOAP/JSON Remote API (`interface/web/remote/`, `remoting*.inc.php`, `remote.d/`, `remoting_client/`, `importer.inc.php`) — replaced by RivoCP OpenAPI 3.1 | 849 | −32,990 |
| **6** | Legacy PHP Provisioning Daemon (`server/server.php`, `cron.php`, `plugins-*`, `mods-*`, `server/lib/`, `server/cli/`) — replaced by 100 % native Go `rivocpd` (`RivoCP/agent`) | 136 | −50,496 |
| **Total (Gesamt)** | **17 legacy subsystems / EOL distros & PHP daemon removed (~30.5% of legacy core)** | **1,906** | **−155,226** |

> **Current Core Footprint:** `~7,021` files / `~353,557` legacy lines remaining (down from `~508,783` lines before cleanup — **155,226 legacy lines eliminated**).

---

## 🚀 Installation & Fork Updates

RivoCP is organized into three dedicated repositories under **[github.com/RivoCP](https://github.com/RivoCP)**:

| Repository | Purpose |
| --- | --- |
| **[RivoCP/rivocp](https://github.com/RivoCP/rivocp)** | Core Control Panel (`panel/` Laravel 13 + Filament 5 + OpenAPI 3.1), Templates (`server/conf/`), Migrations & Tests |
| **[RivoCP/autoinstaller](https://github.com/RivoCP/autoinstaller)** | Bare-Metal & VM Multi-Server AutoInstaller (`--role=master\|web\|ftp\|db\|mail\|dns\|all`) + `get.rivocp.com` Worker |
| **[RivoCP/docker](https://github.com/RivoCP/docker)** | Official systemd Docker images (`ghcr.io/rivocp/*`), Compose V2 stack & E2E test harness |
| **[RivoCP/registry](https://github.com/RivoCP/registry)** | Official Extension, Module & Theme Store Registry (`registry.json`, JSON Schemas & Starter Templates) |
| **[RivoCP/agent](https://github.com/RivoCP/agent)** | Zero-dependency Go provisioning & realtime monitoring daemon (`rivocpd`, static `amd64`/`arm64` binary) |

### Fresh Server Installation (Non-Docker, Debian 12–13 / Ubuntu 22.04–26.04)
```bash
git clone https://github.com/RivoCP/autoinstaller.git /opt/rivocp-autoinstaller
cd /opt/rivocp-autoinstaller
./rivocp-ai.sh --role=all --use-php=8.2,8.3,8.4,8.5
# Installed PHP-FPM versions are auto-discovered and registered automatically by the daemon & RivoCP UI
```

### Local Docker Testing
```bash
git clone https://github.com/RivoCP/docker.git rivocp-docker
cd rivocp-docker
bash ./rivocp-docker.sh image debian12
bash ./rivocp-docker.sh install debian12 apache --use-php=8.5
docker compose up -d
```

### Fork Updates & Migrations

`server/scripts/update_runner.sh` pulls releases directly from GitHub (`RivoCP/rivocp` by default, configurable via `$conf['fork_github_repo']` / `$conf['fork_version_url']` / `$conf['fork_github_token']` in `config.inc.local.php` or environment variables). Stable releases are verified against their `.sha256` checksum before unpacking:

```bash
# Public repo (stable verifies SHA-256 checksum)
server/scripts/update_runner.sh stable

# Private repo (pass a GitHub Personal Access Token)
GITHUB_TOKEN=ghp_... server/scripts/update_runner.sh stable
```

Fork-specific database migrations live in [`install/sql/fork/`](install/sql/fork/README.md) and are tracked in `sys_fork_migrations` so they never collide with upstream `upd_XXXX.sql` migrations.

---

## 📚 Documentation, Security, Changelog & Contributors
- **Security Policy:** [SECURITY.md](SECURITY.md) (Private Vulnerability Reporting, CodeQL, Trivy, OpenSSF Scorecard & SLSA Provenance)
- **Changelog:** [CHANGELOG.md](CHANGELOG.md)
- **Contributors:** [CONTRIBUTORS.md](CONTRIBUTORS.md)
- **Contributing Guide:** [CONTRIBUTING.md](CONTRIBUTING.md)
- **License:** [LICENSE](LICENSE) (`AGPL-3.0-or-later`; upstream ISPConfig 3 BSD-3-Clause notices preserved in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md))
