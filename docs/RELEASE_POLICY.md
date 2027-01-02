# RivoCP Release & Micro-Patch Policy

Starting with **`v1.0.0`**, RivoCP uses a **two-tier delivery model** that combines clean Semantic Versioning releases with **signed, zero-downtime Micro-Patches** (`RivoCP/registry/patches.json`) so small fixes do not require cutting a new full release every time.

---

## 1. Release Tiers & Decision Matrix

| Tier | Format | Delivery Channel | When to Use |
| :--- | :--- | :--- | :--- |
| **Micro-Patch (Hotfix)** | `HF-YYYY-MM-DD-NN` | `RivoCP/registry/patches.json` → **System → Updates & Patches** (`rivocpd` 1-click Apply & Rollback) | Isolated PHP / Blade / config bugfixes (1–5 files), UI/i18n fixes, urgent security hotfixes with **no** DB migration, **no** Composer/npm lockfile change, and **no** Go binary change. |
| **Patch Release** | `v1.Y.Z` | GitHub Release (`RivoCP/rivocp`, `RivoCP/agent`, etc.) → `stable` channel | Bundled bugfixes accumulated since last release, Composer/npm/Go CVE updates, Go agent (`rivocpd`) fixes, or Vite frontend asset rebuilds. |
| **Minor Release** | `v1.Y.0` | GitHub Release (`stable` channel) | New modules, features, new SQL migrations (`install/sql/fork/*.sql`), or new daemon capabilities. |
| **Major Release** | `vX.0.0` | GitHub Release (`stable` channel) | Major milestones or breaking architectural changes (starting with **`v1.0.0`**). |

---

## 2. Micro-Patch Workflow (Active Default for Small Fixes)

1. **Fix & Test on `main`:** Commit and push the fix to `RivoCP/rivocp` (`main`), add a note under `## [Unreleased]` in `CHANGELOG.md`, and wait for green CI.
2. **Pin to Immutable Commit SHA:** Compute the SHA-256 hash of each modified file and reference it via `https://raw.githubusercontent.com/RivoCP/rivocp/<full-commit-sha>/panel/...` (never floating `main` URLs, ensuring deterministic SHA-256 verification).
3. **Publish to `RivoCP/registry/patches.json`:**
   ```json
   {
     "id": "HF-2027-01-05-01",
     "title": "Short descriptive title",
     "description": "What the hotfix resolves.",
     "severity": "recommended",
     "applies_to": ">=1.0.0 <1.0.1",
     "released_at": "2027-01-05",
     "files": [
       {
         "target_path": "app/Services/Example.php",
         "url": "https://raw.githubusercontent.com/RivoCP/rivocp/<commit-sha>/panel/app/Services/Example.php",
         "sha256": "<64-char-lowercase-hex>"
       }
     ],
     "post_actions": ["filament:optimize"]
   }
   ```
4. **1-Click Apply & Rollback:** Administrators apply or roll back the patch directly in **RivoCP → System → Updates & Patches**. `UpdateCatalogService` enforces HTTPS from `raw.githubusercontent.com/RivoCP/`, 64-hex SHA-256 validation, and path-traversal guards before queuing `hotfix_apply` / `hotfix_rollback` for `rivocpd`.
5. **Rollup on Next Release:** When `v1.0.1` (or `v1.1.0`) is tagged, every hotfix is already included in the release tarball; set `"applies_to": ">=1.0.0 <1.0.1"` so upgraded servers skip superseded patches automatically.

---

## 3. Independent Repository Versioning & Docker Image Tagging (`v1.0.0+`)

All 6 repositories start at **`v1.0.0`** as the GA baseline, and **version independently afterwards** based on their own actual changes and applied patches (e.g. `RivoCP/rivocp` may advance to `v1.0.0` + `HF-2027-01-05-01` → `v1.0.1` while `RivoCP/agent` stays at `v1.0.0` until the Go daemon changes). Docker images (`ghcr.io/rivocp/rivocp-base`) are always tagged alongside releases (`:1.0.0`, `:1.0`, `:latest`).

| Repository | Release Artifacts | Versioning Rule |
| :--- | :--- | :--- |
| **`RivoCP/rivocp`** | `RivoCP-<ver>.tar.gz`, `ISPConfig-<ver>.tar.gz`, SLSA Provenance | Advances per applied patches / panel releases (`1.0.0` + `HF-*` → `1.0.1`) |
| **`RivoCP/agent`** (`rivocpd`) | `rivocpd-linux-{amd64,arm64}`, versioned binaries + SHA-256 | Independent semver whenever `rivocpd` changes |
| **`RivoCP/crowdsec-agent`** | `crowdsec-node-agent-linux-{amd64,arm64}`, `SHA256SUMS`, `hub/` | Independent semver + rolling `agent-latest` |
| **`RivoCP/autoinstaller`** | Installer & `rivocp-update.sh` | Independent semver on installer changes |
| **`RivoCP/docker`** | Multi-arch `ghcr.io/rivocp/rivocp-base:<ver>` & `:latest` + SLSA | Tagged on every base image / Compose / OS update |
| **`RivoCP/registry`** | `registry.json`, `apps.json`, `patches.json`, `docker-templates.json` | Live rolling catalog on `main` + milestone tags |

---

## 4. Update Channels

- **`stable` (Default for Production):** Installs/updates to the latest tagged GitHub Release (`v1.0.0`, `v1.0.1`, …) plus optional `HF-*` micro-patches from `patches.json`.
- **`dev` (Testing / Staging):** Tracks `main` directly via `rivocp-update --channel=dev`.
