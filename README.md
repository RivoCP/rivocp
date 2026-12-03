<div align="center">
  <img src=".github/assets/social-banner.png" alt="ISPConfig 3 Fork Banner" width="100%" />

  # ISPConfig 3 (gOOvER Fork)

  **Hardened & Modernized Linux Hosting Control Panel — GitHub-First Fork**

  [![Code Quality](https://github.com/gOOvER/ispconfig3/actions/workflows/quality.yml/badge.svg)](https://github.com/gOOvER/ispconfig3/actions/workflows/quality.yml)
  [![Release](https://github.com/gOOvER/ispconfig3/actions/workflows/release.yml/badge.svg)](https://github.com/gOOvER/ispconfig3/actions/workflows/release.yml)
  [![GitHub Release](https://img.shields.io/github/v/release/gOOvER/ispconfig3?include_prereleases&label=Version&color=brightgreen&logo=github)](https://github.com/gOOvER/ispconfig3/releases/latest)
  [![PHP](https://img.shields.io/badge/PHP-8.1%20%7C%208.2%20%7C%208.3%20%7C%208.4-777bb4?logo=php&logoColor=white)](#-supported-php-versions)
  [![License](https://img.shields.io/badge/License-BSD--3--Clause-blue.svg)](LICENSE)
  [![Support](https://img.shields.io/badge/Support-donate.goover.dev-ff69b4?logo=ko-fi&logoColor=white)](https://donate.goover.dev)
</div>

---

## ✨ Overview

This repository is a personal, actively maintained **GitHub fork** of **ISPConfig 3** (based on `3.3dev`), focused on faster iteration, security hardening, PHP 8.x compatibility, database/session performance optimizations, and modern GitHub Actions CI/CD.

### Core Capabilities
- Manage single servers, multiserver setups, and mirrored clusters from one control panel
- Webserver management (Apache2 & NGINX, multi-PHP-FPM)
- Mailserver management (Postfix, Dovecot, Rspamd / Amavis)
- DNS server management (BIND9 & PowerDNS)
- Database management (MariaDB & MySQL)
- Let's Encrypt automation (`acme.sh` & `certbot`)
- Role-based access: Administrator, Reseller, Client, and Mailuser login

---

## 🖥️ Supported Stack

### Supported Daemons
- **HTTP:** Apache2 and NGINX
- **HTTP Stats:** Webalizer, GoAccess, and AWStats
- **TLS / ACME:** `acme.sh` and `certbot`
- **SMTP:** Postfix
- **POP3 / IMAP:** Dovecot
- **Spamfilter:** Rspamd and Amavis
- **FTP:** PureFTPD
- **DNS:** BIND9 and PowerDNS
- **Database:** MariaDB and MySQL

### Supported Operating Systems
- Debian 11 – 13
- Ubuntu 22.04 – 24.04
- AlmaLinux 8 – 10
- Rocky Linux 8 – 10
- CentOS 8

### Supported PHP Versions
Multiple PHP versions are supported on the same server for hosted websites. For the control panel itself, **PHP 8.1 – 8.4** is tested in GitHub Actions (7.4+ remains compatible).

---

## 🚀 Installation & Fork Updates

### Fresh Server Installation (Non-Docker, Debian 11–13 / Ubuntu 22.04–26.04)
The AutoInstaller is integrated directly into [`autoinstaller/`](autoinstaller/README.md) and automatically installs from the local monorepo checkout (`--channel=local`):

```bash
git clone https://github.com/gOOvER/ispconfig3.git /opt/ispconfig3-src
cd /opt/ispconfig3-src/autoinstaller
./ispc3-ai.sh
```

### Fork Updates & Migrations

`server/scripts/update_runner.sh` pulls releases directly from GitHub (`gOOvER/ispconfig3` by default, configurable via `$conf['fork_github_repo']` / `$conf['fork_version_url']` / `$conf['fork_github_token']` in `config.inc.local.php` or environment variables). Stable releases are verified against their `.sha256` checksum before unpacking:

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
