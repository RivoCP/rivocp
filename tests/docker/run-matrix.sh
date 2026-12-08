#!/usr/bin/env bash
set -euo pipefail

OS="${1:-debian12}"
FILTER="${2:-}"
COMPOSE_FILE="$(cd "$(dirname "$0")/../.." && pwd)/docker-compose.test.yml"

case "$OS" in
  all)           TARGETS=(panel-debian12 panel-debian13 panel-debiantesting panel-ubuntu2204 panel-ubuntu2404 panel-ubuntu2604 panel-el9 panel-el10 autoinstaller-debian12 autoinstaller-debian13 autoinstaller-ubuntu2204 autoinstaller-ubuntu2404) ;;
  multiserver)   TARGETS=(multiserver-test) ;;
  agent)         TARGETS=(agent-go) ;;
  autoinstaller) TARGETS=(autoinstaller-debian12 autoinstaller-debian13 autoinstaller-ubuntu2204 autoinstaller-ubuntu2404) ;;
  *)             TARGETS=("panel-${OS}") ;;
esac

cleanup() {
  docker compose -f "$COMPOSE_FILE" --profile matrix --profile multiserver --profile agent --profile autoinstaller down -v --remove-orphans >/dev/null 2>&1 || true
}
trap cleanup EXIT

FAILED=0
for svc in "${TARGETS[@]}"; do
  echo ""
  echo "============================================================"
  echo " Running RivoCP Docker Test Suite: ${svc}"
  echo "============================================================"
  if [[ -n "$FILTER" && "$svc" != "agent-go" && "$svc" != autoinstaller-* ]]; then
    docker compose -f "$COMPOSE_FILE" --profile matrix --profile multiserver --profile agent --profile autoinstaller run --rm --build "$svc" \
      sh -c "php -v && php -d memory_limit=512M vendor/bin/phpunit --filter=${FILTER}" || FAILED=1
  else
    docker compose -f "$COMPOSE_FILE" --profile matrix --profile multiserver --profile agent --profile autoinstaller run --rm --build "$svc" || FAILED=1
  fi
done

exit "$FAILED"
