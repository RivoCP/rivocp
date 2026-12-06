# RivoCP Test Suite (Multi-OS Docker Matrix, Security, Stress & Multi-Server)

RivoCP's automated test suite runs cleanly inside **Linux Docker containers** across all supported operating systems using the exact upstream PHP 8.5 packages (`packages.sury.org` on Debian, `ppa:ondrej/php` on Ubuntu), MariaDB 12, Redis 8, and Go (`rivocpd`).

## Supported OS Test Matrix

| Target | Base Image | PHP | Services |
|---|---|---|---|
| `debian12` | `debian:12-slim` (Bookworm) | PHP 8.5 (Sury) | MariaDB 12 + Redis 8 |
| `debian13` | `debian:13-slim` (Trixie) | PHP 8.5 (Sury) | MariaDB 12 + Redis 8 |
| `debiantesting` | `debian:testing-slim` (Testing) | PHP 8.5 (Sury) | MariaDB 12 + Redis 8 |
| `ubuntu2204` | `ubuntu:22.04` (Jammy LTS) | PHP 8.5 (Ondřej) | MariaDB 12 + Redis 8 |
| `ubuntu2404` | `ubuntu:24.04` (Noble LTS) | PHP 8.5 (Ondřej) | MariaDB 12 + Redis 8 |
| `ubuntu2604` | `ubuntu:26.04` (Resolute LTS) | PHP 8.5 (Ondřej) | MariaDB 12 + Redis 8 |
| `el9` | `almalinux:9` (RHEL / Rocky / Alma 9) | PHP 8.5 (Remi) | MariaDB 12 + Redis 8 |
| `el10` | `almalinux:10` (RHEL / Rocky / Alma 10) | PHP 8.5 (Remi) | MariaDB 12 + Redis 8 |
| `multiserver` | 4-Node Cluster Topology | PHP 8.5 | Master + Web Slave + Web Mirror + Mail Slave |
| `agent` | `golang:latest` | Go 1.27+ | `rivocpd` (`go test -v -race ./...`) |

## Quick Start

### Windows (PowerShell)
```powershell
# Single OS (default: Debian 12 + MariaDB + Redis + composer audit + PHPUnit)
.\tests\docker\run-matrix.ps1

# Full Multi-OS Matrix (Debian 12, Debian 13, Ubuntu 22.04, Ubuntu 24.04)
.\tests\docker\run-matrix.ps1 -Os all

# Multi-Server Cluster Topology Tests only
.\tests\docker\run-matrix.ps1 -Os multiserver

# Go rivocpd Agent Tests with Race Detector
.\tests\docker\run-matrix.ps1 -Os agent

# Filter specific test class (e.g. OWASP Security or Stress tests)
.\tests\docker\run-matrix.ps1 -Os debian12 -Filter SecurityOwaspAndCveRegressionTest
```

### Linux / macOS (Bash)
```bash
bash ./tests/docker/run-matrix.sh debian12
bash ./tests/docker/run-matrix.sh all
bash ./tests/docker/run-matrix.sh multiserver
bash ./tests/docker/run-matrix.sh agent
```

## Included Test Suites (`panel/tests/`)

1. **OWASP Top 10 & CVE Regression (`SecurityOwaspAndCveRegressionTest`):**
   - A01 Broken Access Control (BFLA across all Admin APIs & `/_internal/admin-auth`)
   - A02 Single-Use Login Token Replay, HMAC-SHA256 Webhook verification, SSRF URL scheme rejection, hidden secrets
   - A03 SQL Injection, PHP Object Injection (`unserialize` CVE class), INI newline injection
   - A05 Defense-in-depth HTTP Security Headers
   - A07 Brute-force `429` throttling & 2FA bypass prevention
2. **Stress & Performance (`StressAndPerformanceTest`):**
   - 1,000-job Agent Datalog poll/ack drain with DoS `limit=100` cap
   - 500 domains × 20 tenants zero-leakage isolation under load
   - 2,500-key `ServerConfigIni` lossless merge benchmark
   - 100-request burst single-use token replay stress test
3. **Multi-Server Cluster Topology (`MultiServerClusterTest`, `MultiServerAgentTopologyTest`):**
   - 4-node cluster job routing isolation (`master`, `web-slave`, `web-mirror`, `mail-slave`)
   - Mirror replication with independent `server.updated` cursors
   - Per-node `monitor_data` telemetry isolation & live migration queueing
4. **Static Security & DSGVO Invariant Scanner (`StaticSecurityInvariantTest`):**
   - Blocks unsafe `unserialize()`, `eval()`/`create_function()`, external CDN URLs (DSGVO), committed private keys, and interpolated raw SQL.
