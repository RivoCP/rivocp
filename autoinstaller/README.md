# ISPConfig 3 Fork — AutoInstaller (Non-Docker / Bare-Metal & VM)

This directory contains the integrated **AutoInstaller** for Debian (11 – 13) and Ubuntu (22.04 – 26.04) servers (`amd64` / `x86_64`).

Unlike upstream (where the autoinstaller lives in a separate GitLab repository), it is integrated directly into this monorepo so fresh server installations always match the exact code of your fork without external `ispconfig.org` / GitLab downloads.

## Supported Distributions
- Debian 11, 12, 13
- Ubuntu 22.04, 24.04, 26.04

## Installation on a Fresh Server (Non-Docker)

```bash
git clone https://github.com/gOOvER/ispconfig3.git /opt/ispconfig3-src
cd /opt/ispconfig3-src/autoinstaller
./ispc3-ai.sh
```

Because `ispc3-ai.sh` detects the parent monorepo (`../install/install.php`), it defaults automatically to `--channel=local` and installs directly from the local checkout.

### Common Options
```bash
# NGINX instead of Apache2, skip Mailman, verbose debug log
./ispc3-ai.sh --use-nginx --no-mailman --debug

# Specific PHP versions only
./ispc3-ai.sh --use-php=8.3,8.4

# Show all available flags
./ispc3-ai.sh --help
```

### Remote GitHub Channels (Optional)
- `--channel=local` *(default in monorepo)* — installs from `../install/install.php`
- `--channel=stable` — downloads the latest GitHub Release from `ISPCONFIG_REPO` (`gOOvER/ispconfig3`) and verifies its `.sha256` checksum
- `--channel=dev` — downloads the `main` branch archive from `ISPCONFIG_REPO`

For private repositories, export `GITHUB_TOKEN=ghp_...` before running `./ispc3-ai.sh`.
