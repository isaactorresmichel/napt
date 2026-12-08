#!/usr/bin/env bash
#
# Smoke test básico para un entorno local.
#
# Uso:
#   ./scripts/smoke-test.sh http://napt-legacy.localhost:8080
#   ./scripts/smoke-test.sh http://napt-next.localhost:8090
#
set -uo pipefail

BASE="${1:-}"
if [[ -z "$BASE" ]]; then
  echo "Uso: $0 <base-url>" >&2
  exit 1
fi

BASE="${BASE%/}"

check() {
  local path="$1"
  local expect="$2"
  local label="$3"
  local code
  code="$(curl -s -o /dev/null -w '%{http_code}' -m 15 "$BASE$path" || true)"
  if [[ "$code" == "$expect" ]]; then
    printf '  ✓ %-30s %s\n' "$label" "$code"
  else
    printf '  ✗ %-30s %s (esperado %s)\n' "$label" "$code" "$expect"
    FAIL=1
  fi
}

FAIL=0
echo "Smoke test: $BASE"
echo

check "/" "200" "Home"
check "/es/" "200" "Home ES"
check "/wp-json/" "200" "REST API"
check "/feed/" "200" "Feed RSS"

# El login cambia de ruta entre legacy (/app) y Bedrock (/wp).
if [[ "$BASE" == *":8080"* ]]; then
  check "/app/wp-login.php" "200" "Login legacy"
else
  check "/wp/wp-login.php" "200" "Login Bedrock"
fi

# Opcionales: no fallan si no existe la tienda.
printf '\n  · Shop:   %s\n' "$(curl -s -o /dev/null -w '%{http_code}' -m 10 "$BASE/shop/" || true)"
printf '  · Admin:  %s\n' "$(curl -s -o /dev/null -w '%{http_code}' -m 10 "$BASE/wp/wp-admin/" || true)"

echo
if [[ "$FAIL" -eq 0 ]]; then
  echo "✓ Smoke test OK"
  exit 0
else
  echo "✗ Hay fallos; revisa logs del contenedor."
  exit 1
fi
