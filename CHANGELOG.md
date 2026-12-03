# Changelog

All notable changes to this ISPConfig 3 fork will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Integrated the AutoInstaller directly into `autoinstaller/` (monorepo) for bare-metal/VM Debian (11–13) and Ubuntu (22.04–26.04) installations with automatic `--channel=local` support (plus GitHub `stable` SHA-256 and `dev` channels).
- Collision-free fork database migration runner (`install/lib/fork_migrations.inc.php`, `install/sql/fork/`, `sys_fork_migrations` table) executed automatically during fresh installs and updates without colliding with upstream `upd_XXXX.sql`.
- Configurable fork update settings (`$conf['fork_github_repo']`, `$conf['fork_version_url']`, `$conf['fork_github_token']`) in `install/tpl/config.inc.php.master` (overrideable via `config.inc.local.php`).
- Mandatory SHA-256 checksum verification (`sha256sum -c`) for `stable` GitHub Release downloads in `server/scripts/update_runner.sh`.
- GitHub Actions CI workflow (`.github/workflows/quality.yml`) running PHP syntax checks across PHP 8.1, 8.2, 8.3, and 8.4.
- GitHub Actions Release workflow (`.github/workflows/release.yml`) creating signed/SHA-256-checksummed GitHub Releases (replacing plain FTP uploads).
- GitHub Issue templates (`.github/ISSUE_TEMPLATE/`), Pull Request template (`.github/PULL_REQUEST_TEMPLATE.md`), and `.github/FUNDING.yml`.
- Project branding assets (`.github/assets/logo.svg`, `.github/assets/logo.png`, `.github/assets/social-banner.png`), `CONTRIBUTORS.md`, and `CHANGELOG.md`.

### Changed
- Replaced vendored EOL `SimplePie 1.2.1-dev` (13,817 lines) in `interface/web/dashboard/lib/custom_menu.inc.php` with a lightweight, hardened native PHP `SimpleXMLElement` Atom/RSS parser (`LIBXML_NONET`, HTTP(S)-only URL validation, HTML escaping).
- Migrated repository infrastructure completely from GitLab to GitHub (`gOOvER/ispconfig3`).
- Updated `server/scripts/update_runner.sh` to download updates from GitHub (configurable via `ISPCONFIG_REPO`, with optional `GITHUB_TOKEN` support for private repositories).
- Updated `.git-scripts/syntax.sh` to use `GITHUB_SHA` instead of GitLab's `CI_COMMIT_SHA`.
- Updated `README.md`, `CONTRIBUTING.md`, and `TODO.txt` for the GitHub workflow.

### Security
- Fixed cross-tenant IDOR in `interface/web/sites/ajax_get_json.php` (`getcronplaceholders`), `interface/web/mail/mailinglist.php`, and `interface/web/mail/webmailer.php` by enforcing `$app->tform->getAuthSQL('r')`.
- Hardened Remote API sessions (`interface/lib/classes/remoting.inc.php`): store SHA-256 hashes in `remote_session`, stop logging raw session tokens to `sys_log`, re-validate `remote_user` on session lookup, and trim whitespace in `remote_access_ips` (fixes upstream `#6797`).
- Invalidated single-use 2FA recovery codes in `interface/web/login/otp.php` immediately upon use.
- Synced `client.password` on forced password change (`interface/web/login/force_password_change.php`) and enforced `canceled = 'y'` -> `sys_user.active = 0` on client/reseller creation (fixes upstream `#7099`).
- Replaced shell `openssl` + predictable temp file + manual JSON concatenation in `interface/web/mail/ajax_get_json.php` with native PHP `openssl_pkey_new()` and `json_encode()` (fixes upstream `#6689`).
- Hardened server daemon & plugins: fixed `doveadm` shell loop, null `$web` access, path traversal & root `tar` flags in `backup_plugin.inc.php`; replaced shell `eval` in `letsencrypt.inc.php` with PHP `KEY=VALUE` parsing; removed hardcoded `--no-check-certificate` from URL cronjobs; escaped `postconf -e` in `postfix_server_plugin.inc.php`; made `system::file_put_contents()` atomic and hardened `mount_backup_dir()`/`umount_backup_dir()` & `system_safe()`.
- Hardened integrated `autoinstaller/`: removed unverified GitLab `auto_update_phpmyadmin.sh` root cron download, upgraded Rspamd & Jailkit downloads from plaintext HTTP to HTTPS, replaced deprecated `apt-key` for GoAccess with `/etc/apt/keyrings/goaccess.gpg`, and secured temporary `autoinstall.ini` with `0600` permissions and randomized filename.

### Removed
- Removed legacy VM / OpenVZ management subsystem (`interface/web/vm/`, `openvz_plugin`, `vm_module`, `openvz` remoting/examples/cron/helper scripts, and menu/dashboard search hooks).
- Removed legacy APS (Application Packaging Standard) installer & crawler (`aps_installer`, `aps_plugin`, `aps_crawler`, `interface/web/sites/aps_*`, `aps` remoting/examples, and APS menu/hooks — eliminating Critical Root-LPE and High unauthenticated crawler DoS).
- Removed legacy HHVM support from Apache2/NGINX plugins, form definitions, and templates (eliminating High unescaped shell interpolation in `nginx_plugin`).
- Removed abandoned `PHPIDS` (`interface/lib/classes/IDS/`, `ids.inc.php`, `security/ids.*`, LGPLv3 dependency, and PHP 8.4 compile-time deprecations) while preserving active SQL/Apache/NGINX directive scanners.
- Removed dead frontend assets (`jquery-2.1.0.min.js`, `jquery.tipsy.js`, `uni-form/jquery.js`) and duplicate `fonts.min.css` include in `main.tpl.htm`.
- Removed GitLab configuration and templates (`.gitlab-ci.yml` and `.gitlab/`).
