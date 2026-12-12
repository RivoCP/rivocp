#!/usr/bin/env bash
# RivoCP 1-Click Universal Migration CLI Wrapper
# Supports: auto_detect, ispconfig3, hestiacp, cyberpanel, froxlor, cloudpanel,
#           virtualmin, keyhelp, aapanel (Web & mail_sys), mailcow, stalwart, generic_archive
set -euo pipefail

PANEL_DIR="${RIVOCP_PANEL_DIR:-/usr/local/rivocp/panel}"
FORMAT="${1:-}"
MODE="${2:-api}"
TARGET="${3:-}"
SECRET="${RIVOCP_MIGRATE_SECRET:-}"
LIVE_FLAG=""

usage() {
    cat <<'EOF'
RivoCP 1-Click Universal Migrator CLI

Usage:
  rivocp-migrate.sh list
  rivocp-migrate.sh <adapter> <api|remote_ssh|local_path> <target> [--live] [--server=1] [--user=root] [--port=22]

Adapters:
  auto_detect   Auto-detect installed panel or mail server
  ispconfig3    ISPConfig 3 (/remote/json.php or SSH)
  hestiacp      HestiaCP / VestaCP (:8083/api/ or SSH)
  cyberpanel    CyberPanel (:8090/cloudAPI/ or SSH)
  froxlor       Froxlor (/api.php or SSH)
  cloudpanel    CloudPanel (SSH + clpctl/SQLite)
  virtualmin    Virtualmin / Webmin (:10000/virtual-server/remote.cgi or SSH)
  keyhelp       KeyHelp (/api/v2 or SSH)
  aapanel       aaPanel / BT-Panel Web & Mail Server (mail_sys API or SSH)
  mailcow       Mailcow Dockerized (/api/v1 or SSH)
  stalwart      Stalwart Mail Server (/api/principal + JMAP/IMAP or SSH)
  generic_archive  Local backup archive (.tar.gz / .tar.zst / .zip)

Environment:
  RIVOCP_MIGRATE_SECRET   API key/token, user:pass, or SSH password (avoids shell history exposure)

Examples:
  RIVOCP_MIGRATE_SECRET="MY-API-KEY" rivocp-migrate.sh mailcow api https://mail.example.org
  RIVOCP_MIGRATE_SECRET="API_abc123" rivocp-migrate.sh stalwart api https://mail.example.org:8080 --live
  RIVOCP_MIGRATE_SECRET="myAaPanelSK" rivocp-migrate.sh aapanel api https://panel.example.org:8888
  rivocp-migrate.sh auto_detect remote_ssh 198.51.100.10 --user=root --port=22
EOF
}

if [[ -z "${FORMAT}" || "${FORMAT}" == "-h" || "${FORMAT}" == "--help" ]]; then
    usage
    exit 0
fi

if [[ "${FORMAT}" == "list" ]]; then
    exec php "${PANEL_DIR}/artisan" rivocp:cli migrate:adapters --json
fi

if [[ -z "${TARGET}" ]]; then
    echo "Error: <target> (API URL, SSH host, or local path) is required." >&2
    usage
    exit 1
fi

shift 3 || true
EXTRA_ARGS=("$@")
CMD=(php "${PANEL_DIR}/artisan" rivocp:cli migrate:run "${TARGET}" "--format=${FORMAT}" "--mode=${MODE}")
if [[ -n "${SECRET}" ]]; then
    CMD+=("--secret=${SECRET}")
fi
if [[ ${#EXTRA_ARGS[@]} -gt 0 ]]; then
    CMD+=("${EXTRA_ARGS[@]}")
fi

exec "${CMD[@]}"
