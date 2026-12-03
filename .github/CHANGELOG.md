# Changelog

All notable changes to this ISPConfig 3 fork will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Collision-free fork database migration runner (`install/lib/fork_migrations.inc.php`, `install/sql/fork/`, `sys_fork_migrations` table) executed automatically during fresh installs and updates without colliding with upstream `upd_XXXX.sql`.
- Configurable fork update settings (`$conf['fork_github_repo']`, `$conf['fork_version_url']`, `$conf['fork_github_token']`) in `install/tpl/config.inc.php.master` (overrideable via `config.inc.local.php`).
- Mandatory SHA-256 checksum verification (`sha256sum -c`) for `stable` GitHub Release downloads in `server/scripts/update_runner.sh`.
- GitHub Actions CI workflow (`.github/workflows/quality.yml`) running PHP syntax checks across PHP 8.1, 8.2, 8.3, and 8.4.
- GitHub Actions Release workflow (`.github/workflows/release.yml`) creating signed/SHA-256-checksummed GitHub Releases (replacing plain FTP uploads).
- GitHub Issue templates (`.github/ISSUE_TEMPLATE/`), Pull Request template (`.github/PULL_REQUEST_TEMPLATE.md`), and `.github/FUNDING.yml`.
- Project branding assets (`.github/assets/logo.svg`, `.github/assets/logo.png`, `.github/assets/social-banner.png`), `CONTRIBUTORS.md`, and `CHANGELOG.md`.

### Changed
- Migrated repository infrastructure completely from GitLab to GitHub (`gOOvER/ispconfig3`).
- Updated `server/scripts/update_runner.sh` to download updates from GitHub (configurable via `ISPCONFIG_REPO`, with optional `GITHUB_TOKEN` support for private repositories).
- Updated `.git-scripts/syntax.sh` to use `GITHUB_SHA` instead of GitLab's `CI_COMMIT_SHA`.
- Updated `README.md`, `CONTRIBUTING.md`, and `TODO.txt` for the GitHub workflow.

### Removed
- Removed GitLab configuration and templates (`.gitlab-ci.yml` and `.gitlab/`).
