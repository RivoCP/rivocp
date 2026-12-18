#!/usr/bin/env bash
# ==============================================================================
# RivoCP — Read-Only aaPanel Mail Server (mail_sys) Complete Export Script
# ==============================================================================
# Run this directly on your existing aaPanel server BEFORE reinstalling it.
# It makes ZERO changes to aaPanel, Postfix, or Dovecot and packages:
#   - manifest.json (domains, mailboxes + password hashes, aliases, domain aliases, DKIM)
#   - postfixadmin.db (hot SQLite backup copy)
#   - vmail/ (all Maildirs, folders, subscriptions, Sieve scripts)
#   - dkim/ (OpenDKIM / Rspamd / mail_sys DKIM private & public keys)
#
# Output: /root/aapanel-mail-export-YYYYMMDD-HHMMSS.tar.gz (+ .sha256)
# ==============================================================================
set -euo pipefail

VMAIL_DIR="${VMAIL_DIR:-/www/vmail}"
POSTFIXADMIN_DB="${POSTFIXADMIN_DB:-${VMAIL_DIR}/postfixadmin.db}"
OUT_DIR="${OUT_DIR:-/root}"
STAMP="$(date +%Y%m%d-%H%M%S)"
ARCHIVE_NAME="aapanel-mail-export-${STAMP}.tar.gz"
ARCHIVE_PATH="${OUT_DIR}/${ARCHIVE_NAME}"
STAGE_DIR="$(mktemp -d /tmp/rivocp-aapanel-mail-export.XXXXXX)"

cleanup() {
    rm -rf "${STAGE_DIR}"
}
trap cleanup EXIT

echo "╔══════════════════════════════════════════════════════════════╗"
echo "║  RivoCP — aaPanel Mail Server (mail_sys) Read-Only Exporter ║"
echo "╚══════════════════════════════════════════════════════════════╝"

if [[ "$(id -u)" -ne 0 ]]; then
    echo "✗ Please run as root (sudo bash $0)." >&2
    exit 1
fi

if [[ ! -d "${VMAIL_DIR}" ]]; then
    echo "✗ Mail directory ${VMAIL_DIR} not found. Set VMAIL_DIR=/path/to/vmail if customized." >&2
    exit 1
fi

if ! command -v python3 >/dev/null 2>&1; then
    echo "✗ python3 is required to safely export SQLite metadata." >&2
    exit 1
fi

mkdir -p "${STAGE_DIR}/vmail" "${STAGE_DIR}/dkim"

echo "┌─ Step 1/4: Exporting mail_sys metadata (domains, mailboxes, aliases, DKIM)"
python3 - "${POSTFIXADMIN_DB}" "${STAGE_DIR}" <<'PYEOF'
import glob
import json
import os
import shutil
import sqlite3
import sys

db_path = sys.argv[1]
stage_dir = sys.argv[2]

manifest = {
    "schema_version": 1,
    "source": "aapanel_mail_sys",
    "domains": [],
    "mailboxes": [],
    "aliases": [],
    "alias_domains": [],
    "dkim": {},
}

if os.path.isfile(db_path):
    # Hot-safe SQLite backup (safe while Postfix/Dovecot are running)
    backup_db = os.path.join(stage_dir, "postfixadmin.db")
    src = sqlite3.connect(f"file:{db_path}?mode=ro", uri=True)
    dst = sqlite3.connect(backup_db)
    with dst:
        src.backup(dst)
    dst.close()
    src.close()

    conn = sqlite3.connect(backup_db)
    conn.row_factory = sqlite3.Row
    cur = conn.cursor()

    tables = {r[0] for r in cur.execute("SELECT name FROM sqlite_master WHERE type='table'").fetchall()}

    if "domain" in tables:
        for row in cur.execute("SELECT * FROM domain"):
            d = dict(row)
            dom = (d.get("domain") or "").strip().lower()
            if not dom or dom == "ALL":
                continue
            manifest["domains"].append({
                "domain": dom,
                "description": d.get("description") or "",
                "quota": int(d.get("quota") or 0),
                "maxquota": int(d.get("maxquota") or 0),
                "active": bool(int(d.get("active", 1))),
            })

    if "mailbox" in tables:
        for row in cur.execute("SELECT * FROM mailbox"):
            m = dict(row)
            username = (m.get("username") or "").strip().lower()
            if not username or "@" not in username:
                continue
            local_part, dom = username.split("@", 1)
            manifest["mailboxes"].append({
                "email": username,
                "local_part": (m.get("local_part") or local_part).strip().lower(),
                "domain": (m.get("domain") or dom).strip().lower(),
                "password": m.get("password") or "",
                "name": m.get("name") or "",
                "maildir": m.get("maildir") or f"{dom}/{local_part}/",
                "quota": int(m.get("quota") or 0),
                "active": bool(int(m.get("active", 1))),
            })

    if "alias" in tables:
        for row in cur.execute("SELECT * FROM alias"):
            a = dict(row)
            addr = (a.get("address") or "").strip().lower()
            goto = (a.get("goto") or "").strip().lower()
            if not addr or not goto:
                continue
            # Skip self-only mailbox delivery rows (PostfixAdmin creates address == goto for each mailbox)
            goto_parts = [g.strip() for g in goto.split(",") if g.strip()]
            if goto_parts == [addr]:
                continue
            manifest["aliases"].append({
                "source": addr,
                "destination": ",".join(goto_parts),
                "domain": (a.get("domain") or (addr.split("@", 1)[1] if "@" in addr else "")).strip().lower(),
                "active": bool(int(a.get("active", 1))),
            })

    if "alias_domain" in tables:
        for row in cur.execute("SELECT * FROM alias_domain"):
            ad = dict(row)
            src_dom = (ad.get("alias_domain") or "").strip().lower()
            tgt_dom = (ad.get("target_domain") or "").strip().lower()
            if src_dom and tgt_dom:
                manifest["alias_domains"].append({
                    "source_domain": src_dom,
                    "target_domain": tgt_dom,
                    "active": bool(int(ad.get("active", 1))),
                })

    conn.close()
else:
    print(f"⚠ {db_path} not found — continuing with filesystem Maildir scan only.", file=sys.stderr)

# Collect DKIM keys from OpenDKIM / Rspamd / aaPanel mail_sys
dkim_dir = os.path.join(stage_dir, "dkim")
dkim_domains = {d["domain"] for d in manifest["domains"]}
for dom in sorted(dkim_domains):
    priv_candidates = [
        f"/etc/opendkim/keys/{dom}/default.private",
        f"/etc/rspamd/dkim/{dom}.default.key",
        f"/var/lib/rspamd/dkim/{dom}.default.key",
        f"/www/server/panel/plugin/mail_sys/data/dkim/{dom}/default.private",
    ]
    priv_candidates.extend(glob.glob(f"/etc/opendkim/keys/{dom}/*.private"))
    priv_candidates.extend(glob.glob(f"/etc/rspamd/dkim/{dom}.*.key"))

    for priv in priv_candidates:
        if os.path.isfile(priv):
            base = os.path.basename(priv)
            selector = "default"
            if base.endswith(".private"):
                selector = base[:-8] or "default"
            elif base.startswith(dom + ".") and base.endswith(".key"):
                selector = base[len(dom) + 1:-4] or "default"

            with open(priv, "r", encoding="utf-8", errors="ignore") as f:
                priv_pem = f.read().strip()

            pub_txt = ""
            txt_candidate = os.path.join(os.path.dirname(priv), f"{selector}.txt")
            if os.path.isfile(txt_candidate):
                with open(txt_candidate, "r", encoding="utf-8", errors="ignore") as f:
                    pub_txt = f.read().strip()

            shutil.copy2(priv, os.path.join(dkim_dir, f"{dom}.{selector}.key"))
            manifest["dkim"][dom] = {
                "selector": selector,
                "private_key": priv_pem,
                "public_txt": pub_txt,
            }
            break

with open(os.path.join(stage_dir, "manifest.json"), "w", encoding="utf-8") as f:
    json.dump(manifest, f, indent=2, ensure_ascii=False)

print(f"  ✓ Domains: {len(manifest['domains'])} | Mailboxes: {len(manifest['mailboxes'])} | Aliases: {len(manifest['aliases'])} | DKIM keys: {len(manifest['dkim'])}")
PYEOF

echo "┌─ Step 2/4: Copying Maildirs from ${VMAIL_DIR}"
if command -v rsync >/dev/null 2>&1; then
    rsync -a --exclude='postfixadmin.db*' --exclude='*.sock' "${VMAIL_DIR}/" "${STAGE_DIR}/vmail/"
else
    cp -a "${VMAIL_DIR}/." "${STAGE_DIR}/vmail/"
    rm -f "${STAGE_DIR}/vmail/postfixadmin.db"*
fi
echo "  ✓ Maildirs copied ($(du -sh "${STAGE_DIR}/vmail" | awk '{print $1}'))"

echo "┌─ Step 3/4: Packing archive ${ARCHIVE_PATH}"
mkdir -p "${OUT_DIR}"
tar -C "${STAGE_DIR}" -czf "${ARCHIVE_PATH}" .
chmod 600 "${ARCHIVE_PATH}"

echo "┌─ Step 4/4: Writing SHA-256 checksum"
sha256sum "${ARCHIVE_PATH}" > "${ARCHIVE_PATH}.sha256"
SHA="$(awk '{print $1}' "${ARCHIVE_PATH}.sha256")"
SIZE="$(du -sh "${ARCHIVE_PATH}" | awk '{print $1}')"

echo "└─ Done!"
echo ""
echo "  Archive : ${ARCHIVE_PATH} (${SIZE})"
echo "  SHA-256 : ${SHA}"
echo ""
echo "Next steps:"
echo "  1. Download ${ARCHIVE_PATH} (and .sha256) to your PC or external storage."
echo "  2. Reinstall your server (Debian 12/13 or Ubuntu 24.04) and install RivoCP."
echo "  3. Upload the archive to /var/backup/${ARCHIVE_NAME} on the new RivoCP server."
echo "  4. In RivoCP: Server konfigurieren -> Migration & Import -> aaPanel Mail-Backup"
echo "     (or run: php /usr/local/rivocp/panel/artisan rivocp:cli migrate:aapanel-mail /var/backup/${ARCHIVE_NAME} --live)"
