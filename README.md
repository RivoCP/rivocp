<div align="center">
  <img src=".github/assets/social-banner.png" alt="RivoCP Banner" width="100%" />

  # RivoCP

  **Modern, Modular Multi-Server Linux Hosting Control Panel (Laravel 13 + Filament 5 + OpenAPI 3.1)**

  [![Code Quality](https://github.com/RivoCP/rivocp/actions/workflows/quality.yml/badge.svg)](https://github.com/RivoCP/rivocp/actions/workflows/quality.yml)
  [![Release](https://github.com/RivoCP/rivocp/actions/workflows/release.yml/badge.svg)](https://github.com/RivoCP/rivocp/actions/workflows/release.yml)
  [![GitHub Release](https://img.shields.io/github/v/release/RivoCP/rivocp?include_prereleases&label=Version&color=brightgreen&logo=github)](https://github.com/RivoCP/rivocp/releases/latest)
  [![PHP](https://img.shields.io/badge/PHP-8.2%20%7C%208.3%20%7C%208.4%20%7C%208.5-777bb4?logo=php&logoColor=white)](#-supported-php-versions)
  [![License](https://img.shields.io/badge/License-BSD--3--Clause-blue.svg)](LICENSE)
  [![Support](https://img.shields.io/badge/Support-donate.goover.dev-ff69b4?logo=ko-fi&logoColor=white)](https://donate.goover.dev)
</div>

---

## ✨ Overview

**RivoCP** is a modern, modular, GitHub-first **Linux Hosting Control Panel** powered by **Laravel 13 + Filament 5 + OpenAPI 3.1** on top of a hardened PHP 8.5 server daemon, focused on multi-server modularity, security hardening, zero-config automation, and modern CI/CD.

### Core Capabilities
- Manage single servers, multiserver setups, mirrored clusters, and live node migrations from one control panel
- Webserver management (Apache2, NGINX, NGINX→Apache2 Reverse Proxy, App Proxy, HTTP/3 QUIC, ModSecurity + OWASP CRS, zero-config multi-PHP-FPM)
- Mailserver management (Postfix, Dovecot + Sieve + Zlib, Rspamd, Auto-DKIM, Allowed Senders, Hardening Policies)
- DNS server management (BIND9, PowerDNS, Cloudflare API, `SVCB`/`HTTPS`/`OPENPGPKEY`/`TLSA`)
- Database management (MariaDB/MySQL, PostgreSQL, Valkey/Redis, MongoDB)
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
| **Total (Gesamt)** | **16 legacy subsystems / EOL distros removed (~20.6% of legacy core)** | **1,770** | **−104,730** |

> **Current Core Footprint:** `7,157` files / `~404,053` lines remaining (down from `~508,783` lines before cleanup).

---

## 🚀 Installation & Fork Updates

### Fresh Server Installation (Non-Docker, Debian 12–13 / Ubuntu 22.04–26.04)
The AutoInstaller is integrated directly into [`autoinstaller/`](autoinstaller/README.md) with multi-server role support (`--role=master|web|ftp|db|mail|dns|all`) and automatic `--channel=local` support:

```bash
git clone https://github.com/RivoCP/rivocp.git /opt/ispconfig3-src
cd /opt/ispconfig3-src/autoinstaller
./ispc3-ai.sh --role=all --use-php=8.2,8.3,8.4,8.5
# Installed PHP-FPM versions are auto-discovered and registered automatically by the daemon & RivoCP UI (zero manual path entry)
# Or dedicated multi-server nodes:
# ./ispc3-ai.sh --role=master | --role=web | --role=ftp | --role=db | --role=mail | --role=dns
```

### Local Docker Testing (`docker/` + `compose.yaml`)
A full systemd-based Debian container environment is available in [`docker/`](docker/README.md) with a root [`compose.yaml`](compose.yaml):

```bash
# 1. Build base systemd image (one-time, ~1 min)
bash ./docker/ispc3-docker.sh image debian12

# 2. Build full RivoCP image using the local monorepo autoinstaller (one-time)
bash ./docker/ispc3-docker.sh install debian12 apache --use-php=8.5

# 3. Start container via Docker Compose (Panel: https://127.0.0.1:8080, admin / ispc3admin)
docker compose up -d

# 4. Sync local edits into the running container & run functional tests
bash ./docker/ispc3-docker.sh sync ispc3-test
bash ./docker/ispc3-docker.sh test ispc3-test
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

## 📚 Documentation, Changelog & Contributors
- **Changelog:** [CHANGELOG.md](CHANGELOG.md)
- **Contributors:** [CONTRIBUTORS.md](CONTRIBUTORS.md)
- **Contributing Guide:** [CONTRIBUTING.md](CONTRIBUTING.md)
- **License:** [LICENSE](LICENSE) (BSD-3-Clause)
