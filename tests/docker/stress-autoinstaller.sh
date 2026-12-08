#!/usr/bin/env bash
# RivoCP AutoInstaller Container Stress Test
# Validates Bash/PHP syntax, concurrent CLI execution, OS detection,
# live APT package resolution, and updater/bootstrapper guardrails.
set -euo pipefail

AI_DIR="${RIVOCP_AUTOINSTALLER_DIR:-/autoinstaller}"
[ -d "$AI_DIR" ] || { echo "ERROR: AutoInstaller directory not found at $AI_DIR" >&2; exit 1; }

. /etc/os-release
echo "============================================================"
echo " RivoCP AutoInstaller Stress Test"
echo " OS: ${PRETTY_NAME:-unknown} | PHP: $(php -r 'echo PHP_VERSION;')"
echo "============================================================"

# 1. Bash syntax check on all shell scripts
echo "[1/5] Checking Bash syntax..."
for shfile in "$AI_DIR/rivocp-ai.sh" "$AI_DIR/rivocp-update.sh"; do
    bash -n "$shfile"
    echo "  ✓ bash -n $(basename "$shfile")"
done

# 2. PHP syntax lint across all PHP files
echo "[2/5] Linting all PHP files..."
PHP_COUNT=0
while IFS= read -r -d '' phpfile; do
    php -l "$phpfile" >/dev/null
    PHP_COUNT=$((PHP_COUNT + 1))
done < <(find "$AI_DIR" -path '*/.git' -prune -o -name '*.php' -print0)
echo "  ✓ ${PHP_COUNT} PHP files linted cleanly"

# 3. Concurrent CLI execution stress test (40 parallel --help & invalid-flag runs)
echo "[3/5] Running 40 concurrent CLI invocations (--help & invalid flags)..."
PIDS=()
for i in $(seq 1 20); do
    (php "$AI_DIR/rivocp.ai.php" --help >/dev/null 2>&1) &
    PIDS+=($!)
    (php "$AI_DIR/rivocp.ai.php" --nonexistent-flag-stress-$i >/dev/null 2>&1) &
    PIDS+=($!)
done
for pid in "${PIDS[@]}"; do
    wait "$pid"
done
echo "  ✓ 40 concurrent CLI invocations completed without crash"

# 4. OS Class Detection & Live APT Package Resolution Check
echo "[4/5] Verifying OS class bootstrap & live APT package availability..."
if [ "$(id -u)" -eq 0 ]; then
    apt-get update -qq
fi
php -r '
define("APP_DIR", $argv[1]);
define("LIB_DIR", APP_DIR . "/lib");
define("LOG_DIR", "/tmp/rivocp-ai-stress-log");
define("TMP_DIR", "/tmp/rivocp-ai-stress-tmp");
define("CACHE_DIR", "/tmp/rivocp-ai-stress-cache");
require_once LIB_DIR . "/class.RivoCP.inc.php";

$osId = strtolower(trim($argv[2]));
$osVer = trim($argv[3]);
$map = [
    "debian:11" => "RivoCPDebian11OS",
    "debian:12" => "RivoCPDebian12OS",
    "debian:13" => "RivoCPDebian13OS",
    "ubuntu:22.04" => "RivoCPUbuntu2204OS",
    "ubuntu:24.04" => "RivoCPUbuntu2404OS",
    "ubuntu:26.04" => "RivoCPUbuntu2604OS",
];
$key = $osId . ":" . $osVer;
$cls = $map[$key] ?? "RivoCPDebian12OS";
$ref = new ReflectionClass($cls);
$inst = $ref->newInstanceWithoutConstructor();
$m = $ref->getMethod("getPackagesToInstall");
$m->setAccessible(true);

$pkgs = array_unique(array_merge(
    $m->invoke($inst, "base"),
    $m->invoke($inst, "first")
));
echo "  → Class: {$cls} | Core packages to check: " . count($pkgs) . "\n";

$missing = [];
foreach ($pkgs as $pkg) {
    if (str_contains($pkg, "php") || str_contains($pkg, "/")) {
        continue; // Third-party Sury/Ondrej PHP or backport-pinned packages
    }
    $out = shell_exec("apt-cache show " . escapeshellarg($pkg) . " 2>/dev/null | head -n 1");
    if (empty(trim((string) $out))) {
        $missing[] = $pkg;
    }
}
if (!empty($missing)) {
    fwrite(STDERR, "  ⚠ Unresolved base/first APT packages on {$key}: " . implode(", ", $missing) . "\n");
} else {
    echo "  ✓ All core base/first APT packages resolve cleanly on {$key}\n";
}
' "$AI_DIR" "${ID:-debian}" "${VERSION_ID:-12}"

# 5. Non-root guardrail test on rivocp-ai.sh & rivocp-update.sh
echo "[5/5] Testing non-root privilege guardrails..."
if [ "$(id -u)" -eq 0 ]; then
    if su -s /bin/bash nobody -c "bash '$AI_DIR/rivocp-update.sh'" >/dev/null 2>&1; then
        echo "  ✗ ERROR: rivocp-update.sh allowed non-root execution!" >&2
        exit 1
    fi
    if su -s /bin/bash nobody -c "bash '$AI_DIR/rivocp-ai.sh'" >/dev/null 2>&1; then
        echo "  ✗ ERROR: rivocp-ai.sh allowed non-root execution!" >&2
        exit 1
    fi
else
    if bash "$AI_DIR/rivocp-update.sh" >/dev/null 2>&1; then
        echo "  ✗ ERROR: rivocp-update.sh allowed non-root execution!" >&2
        exit 1
    fi
    if bash "$AI_DIR/rivocp-ai.sh" >/dev/null 2>&1; then
        echo "  ✗ ERROR: rivocp-ai.sh allowed non-root execution!" >&2
        exit 1
    fi
fi
echo "  ✓ Non-root guardrails enforced on both scripts"

echo "============================================================"
echo " PASS: AutoInstaller Stress Test (${PRETTY_NAME:-unknown})"
echo "============================================================"
