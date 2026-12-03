# Changelog

All notable changes to this ISPConfig 3 fork will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- **RivoCP Multi-Tenant Security, RelationManagers, Profile & Impersonation:** Added `BelongsToIspconfigTenant` global Eloquent scope & automatic `sys_userid`/`sys_groupid` ownership stamping across all 18 tenant models (+ `TenantScopingTest` PHPUnit coverage), Reseller-scoped `ClientResource`, embedded RelationManagers (`DnsZone` -> `RecordsRelationManager`; `WebDomain` -> `DatabasesRelationManager` & `FtpUsersRelationManager`), `UserProfile` page (28-language live switcher + password change), and secure Admin/Reseller `"Login as"` client impersonation with topbar return banner.
- **RivoCP Sprint 4 (Monitor & Tools):** Added Admin-only `Job Queue (Datalog)` (`SysDatalogResource`), `System Log` (`SysLogResource`), and `Resync Services` tool page (`ResyncTool`) to inspect pending server daemon jobs, system logs, and trigger full service resyncs via `sys_datalog`.
- **RivoCP Sprint 3 (Email & DNS):** Added full Email & DNS resources (`Mailboxes`, `Aliases & Forwards`, `Spamfilter Policies (Rspamd)`, `Spamfilter Users`, `Whitelist / Blacklist`, `Fetchmail`, `Email Routing`, `DNS Records`, `Secondary DNS Zones`) and completed `Mail Domains` & `DNS Zones` forms with automatic `RecordsDatalog` persistence.
- **RivoCP Sprint 2 (Sites):** Added full Sites resources (`Websites` with multi-tab Domain/PHP/SSL/Stats/Directives form, `Databases`, `Database Users`, `FTP Accounts`, `Shell Users`, `Cron Jobs`, `Protected Folders`, `WebDAV Users`), all wired with automatic `RecordsDatalog` persistence.
- **RivoCP Sprint 1 (System/Admin, Resellers & i18n):** Imported all 28 legacy ISPConfig translations into Laravel `panel/lang/<locale>/rivocp.php` via `php artisan rivocp:import-translations` with automatic `SetUserLocale` middleware; added organized navigation groups (`Clients & Resellers`, `Sites`, `Email`, `DNS`, `Monitor`, `System`) and full admin/reseller resources (`Servers & Config`, `Server IPs`, `PHP Versions`, `Directive Snippets`, `Firewall (UFW)`, `CP Users`, `Remote API Users`, `Interface / System Config`, `Resellers`, `Limit Templates`).
- Added next-generation **RivoCP** (**Laravel 13 + Filament 5**) control panel in `panel/` (PHP 8.5) with native `sys_user` authentication (`IspconfigUserProvider` supporting ISPConfig `crypt()` & bcrypt/argon2 hashes), automatic `RecordsDatalog` Eloquent-to-`sys_datalog` write bridge (+ PHPUnit test suite), live dashboard stats widget, and configured Filament resources (`Client`, `WebDomain`, `MailDomain`, `DnsZone`, `Server`) verified live against Docker `dbispconfig`.
- Integrated the AutoInstaller directly into `autoinstaller/` (monorepo) for bare-metal/VM Debian (11–13) and Ubuntu (22.04–26.04) installations with automatic `--channel=local` support (plus GitHub `stable` SHA-256 and `dev` channels).
- Collision-free fork database migration runner (`install/lib/fork_migrations.inc.php`, `install/sql/fork/`, `sys_fork_migrations` table) executed automatically during fresh installs and updates without colliding with upstream `upd_XXXX.sql`.
- Configurable fork update settings (`$conf['fork_github_repo']`, `$conf['fork_version_url']`, `$conf['fork_github_token']`) in `install/tpl/config.inc.php.master` (overrideable via `config.inc.local.php`).
- Mandatory SHA-256 checksum verification (`sha256sum -c`) for `stable` GitHub Release downloads in `server/scripts/update_runner.sh`.
- GitHub Actions CI workflow (`.github/workflows/quality.yml`) running PHP syntax checks across PHP 8.1, 8.2, 8.3, 8.4, and 8.5.
- GitHub Actions Release workflow (`.github/workflows/release.yml`) creating signed/SHA-256-checksummed GitHub Releases (replacing plain FTP uploads).
- GitHub Issue templates (`.github/ISSUE_TEMPLATE/`), Pull Request template (`.github/PULL_REQUEST_TEMPLATE.md`), and `.github/FUNDING.yml`.
- Project branding assets (`.github/assets/logo.svg`, `.github/assets/logo.png`, `.github/assets/social-banner.png`), `CONTRIBUTORS.md`, and `CHANGELOG.md`.

### Changed
- **Performance (Phase 2):** Removed redundant `SELECT 1` health-check query before every SQL statement in `db_mysql.inc.php` (reconnecting lazily on error `2006`/`2013`/`4031`), switched `insert_id()` to native `mysqli_insert_id()`, switched `interface/lib/classes/session.inc.php` to probabilistic GC (1%) and throttled unchanged `last_updated` writes (60s), added idempotent fork index migration `install/sql/fork/0001_add_performance_indexes.sql`, and switched `server/server.php` to atomic `flock()` locking with change-only rescue config writes.
- Moved Docker test & container environment from `tests/docker/` to the best-practice `docker/` directory with a root `compose.yaml` (Compose V2) and `.dockerignore`, and switched `docker/ispc3-docker.sh` image builds to use the local monorepo `autoinstaller/` (`--channel=local`) instead of upstream `get.ispconfig.org`.
- Replaced vendored EOL `SimplePie 1.2.1-dev` (13,817 lines) in `interface/web/dashboard/lib/custom_menu.inc.php` with a lightweight, hardened native PHP `SimpleXMLElement` Atom/RSS parser (`LIBXML_NONET`, HTTP(S)-only URL validation, HTML escaping).
- Migrated repository infrastructure completely from GitLab to GitHub (`gOOvER/ispconfig3`).
- Updated `server/scripts/update_runner.sh` to download updates from GitHub (configurable via `ISPCONFIG_REPO`, with optional `GITHUB_TOKEN` support for private repositories).
- Updated `.git-scripts/syntax.sh` to use `GITHUB_SHA` instead of GitLab's `CI_COMMIT_SHA`.
- Updated `README.md`, `CONTRIBUTING.md`, and `TODO.txt` for the GitHub workflow.

### Security
- Restricted SMTP STARTTLS in `interface/lib/classes/ispcmail.inc.php` and `server/lib/classes/ispcmail.inc.php` to TLS 1.2 / TLS 1.3 (disabling legacy TLS 1.0/1.1 downgrade).
- Fixed cross-tenant IDOR in `interface/web/sites/ajax_get_json.php` (`getcronplaceholders`), `interface/web/mail/mailinglist.php`, and `interface/web/mail/webmailer.php` by enforcing `$app->tform->getAuthSQL('r')`.
- Hardened Remote API sessions (`interface/lib/classes/remoting.inc.php`): store SHA-256 hashes in `remote_session`, stop logging raw session tokens to `sys_log`, re-validate `remote_user` on session lookup, and trim whitespace in `remote_access_ips` (fixes upstream `#6797`).
- Invalidated single-use 2FA recovery codes in `interface/web/login/otp.php` immediately upon use.
- Synced `client.password` on forced password change (`interface/web/login/force_password_change.php`) and enforced `canceled = 'y'` -> `sys_user.active = 0` on client/reseller creation (fixes upstream `#7099`).
- Replaced shell `openssl` + predictable temp file + manual JSON concatenation in `interface/web/mail/ajax_get_json.php` with native PHP `openssl_pkey_new()` and `json_encode()` (fixes upstream `#6689`).
- Hardened server daemon & plugins: fixed `doveadm` shell loop, null `$web` access, path traversal & root `tar` flags in `backup_plugin.inc.php`; replaced shell `eval` in `letsencrypt.inc.php` with PHP `KEY=VALUE` parsing; removed hardcoded `--no-check-certificate` from URL cronjobs; escaped `postconf -e` in `postfix_server_plugin.inc.php`; made `system::file_put_contents()` atomic and hardened `mount_backup_dir()`/`umount_backup_dir()` & `system_safe()`.
- Hardened integrated `autoinstaller/`: removed unverified GitLab `auto_update_phpmyadmin.sh` root cron download, upgraded Rspamd & Jailkit downloads from plaintext HTTP to HTTPS, replaced deprecated `apt-key` for GoAccess with `/etc/apt/keyrings/goaccess.gpg`, and secured temporary `autoinstall.ini` with `0600` permissions and randomized filename.

### Fixed
- Fixed PHP 8.4/8.5 deprecations & core bugs: replaced `utf8_encode()` with `mb_convert_encoding(..., 'UTF-8', 'ISO-8859-1')` and switched `_setCharset()` to `mysqli_set_charset()` in `db_mysql.inc.php` / `install/lib/mysql.lib.php`; fixed `method_exists($app, 'forceErrorExit')`; replaced deprecated `strftime()` with `date()` in `interface/lib/classes/tform.inc.php`; fixed undefined `$this->tableDef` property access in `interface/lib/classes/listform.inc.php`.
- Fixed `interface/lib/app.inc.php` (`$_SERVER['HTTPS']` isset check and `set_timeout(365 * 24 * 60)` session timeout bug), hardened CSRF token type check (`is_string()`) in `interface/lib/classes/tform_base.inc.php`, and guarded `formatBytes()` against non-numeric / `<= 0` inputs in `interface/lib/classes/functions.inc.php` (fixes upstream `#6525`).
- Fixed upstream bugs: missing `<tmpl_var name='custom_mailfilter'>` in `after` block of `server/conf/sieve_filter.master` (`#7032`), erroneous `IDNTOUTF8` filter on `database_name` in `database_quota_stats.list.php` (`#6767`), Borg backup scan failing on `_failed_` repos (`#6882`) and missing `backup/` dir creation in `downloadBackup()` (`#6407`), Postfix `mysql-virtual_sender-relayauth.cf.master` empty/NULL relay check (`#6517`), and NGINX `rewrite_subdir` / `proxy_directives` newline separation (`#6780`).

### Removed
- **Legacy Cleanup Round 4 (EOL Distros & MyDNS):** Removed 41 EOL distribution configs/libs/templates (**Debian 4–11**, **Ubuntu 16.04–20.04**, **CentOS 5/7**, **Fedora 9/32/33**, **OpenSUSE 11**, **Gentoo**) and obsolete **MyDNS** templates/installer hooks & legacy helper scripts — retaining only active distributions (**Debian 12–13**, **Ubuntu 22.04–26.04**, **AlmaLinux / Rocky Linux 8–10**) and **BIND9 / PowerDNS**.
- **Legacy Cleanup Round 3 (Amavis removal):** Removed obsolete **Amavis / Amavisd-new** templates (`amavisd_*`, `master_cf_amavis*`, `postfix-tag_as_*.re`), helper scripts, UI tab (`spamfilter_amavis_edit.htm`), and Amavis branches in `mail_plugin_dkim`, `postfix_server_plugin`, `mail_module`, installer/updater, and autoinstaller — standardized completely on **Rspamd**.
- **Legacy Cleanup Round 2 (~260 files):** Removed obsolete **XMPP / Metronome** (`xmpp_module`, `xmpp_plugin`, `metronome_libs/`, interface/forms/templates/lang, installer & server config), **Mailman 2** (`mailman_plugin`, `mail_mailinglist_*`, remoting/API examples/docs, Postfix/installer/autoinstaller hooks), **Courier-IMAP & Maildrop** (`maildrop_plugin`, Courier/Maildrop branches & templates — standardized on Dovecot + Sieve), **Bastille Firewall** (`install/apps/bastille-*`, Bastille branches — standardized on UFW), and **Webalizer / AWffull** (`150-webalizer.inc.php`, `recreate_webalizer_stats.php`, autoinstaller packages — standardized on GoAccess / AWStats).
- Removed legacy VM / OpenVZ management subsystem (`interface/web/vm/`, `openvz_plugin`, `vm_module`, `openvz` remoting/examples/cron/helper scripts, and menu/dashboard search hooks).
- Removed legacy APS (Application Packaging Standard) installer & crawler (`aps_installer`, `aps_plugin`, `aps_crawler`, `interface/web/sites/aps_*`, `aps` remoting/examples, and APS menu/hooks — eliminating Critical Root-LPE and High unauthenticated crawler DoS).
- Removed legacy HHVM support from Apache2/NGINX plugins, form definitions, and templates (eliminating High unescaped shell interpolation in `nginx_plugin`).
- Removed abandoned `PHPIDS` (`interface/lib/classes/IDS/`, `ids.inc.php`, `security/ids.*`, LGPLv3 dependency, and PHP 8.4 compile-time deprecations) while preserving active SQL/Apache/NGINX directive scanners.
- Removed dead frontend assets (`jquery-2.1.0.min.js`, `jquery.tipsy.js`, `uni-form/jquery.js`) and duplicate `fonts.min.css` include in `main.tpl.htm`.
- Removed GitLab configuration and templates (`.gitlab-ci.yml` and `.gitlab/`).
