#!/usr/bin/env bash
#
# Levanta el entorno A (legacy) en local.
#
# ⚠️  A es INMUTABLE: este script solo arranca o detiene el stack local. No
# edita código, contenido, compose ni el snapshot congelado de napt-legacy, y
# no borra el volumen de la BD. Solo se usa para consultar, exportar y comparar.
#
# Uso:
#   ./scripts/env-a-up.sh              # build + up (por defecto)
#   ./scripts/env-a-up.sh --no-build   # up sin build (imágenes existentes)
#   ./scripts/env-a-up.sh --rebuild    # build + up aunque ya esté arriba
#   ./scripts/env-a-up.sh --down       # detiene el stack (conserva la BD)
#   ./scripts/env-a-up.sh --url        # imprime la URL y sale (alias: --print)
#   ./scripts/env-a-up.sh --help
#
# Variables opcionales:
#   NAPT_LEGACY_DIR      directorio de A (default: <workspace>/napt-legacy)
#   NAPT_LEGACY_COMPOSE  compose (default: .docker/docker-compose.local.yml)
#   NAPT_LEGACY_URL      URL del sitio (default: http://napt-legacy.localhost:8080)
#   WAIT_TIMEOUT         segundos de espera al arrancar (default: 120)
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LEGACY_DIR="${NAPT_LEGACY_DIR:-$ROOT_DIR/napt-legacy}"
COMPOSE_FILE="${NAPT_LEGACY_COMPOSE:-$LEGACY_DIR/.docker/docker-compose.local.yml}"
SITE_URL="${NAPT_LEGACY_URL:-http://napt-legacy.localhost:8080}"
WAIT_TIMEOUT="${WAIT_TIMEOUT:-120}"

DO_BUILD=1
FORCE_REBUILD=0
DO_DOWN=0
PRINT_URL=0

usage() {
  sed -n '3,22p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

while (( $# > 0 )); do
  case "$1" in
    --no-build)     DO_BUILD=0 ;;
    --rebuild)      FORCE_REBUILD=1 ;;
    --down)         DO_DOWN=1 ;;
    --url|--print)  PRINT_URL=1 ;;
    -h|--help)      usage; exit 0 ;;
    *) echo "Opción no válida: $1 (usa --help)" >&2; exit 2 ;;
  esac
  shift
done

compose() { docker compose -f "$COMPOSE_FILE" "$@"; }

require_docker() {
  if ! command -v docker >/dev/null 2>&1; then
    echo "✗ Docker no está instalado o no está en PATH." >&2
    exit 1
  fi
  if ! docker compose version >/dev/null 2>&1; then
    echo "✗ 'docker compose' (v2) no está disponible." >&2
    exit 1
  fi
  if ! docker info >/dev/null 2>&1; then
    echo "✗ El daemon de Docker no responde. ¿Docker Desktop está corriendo?" >&2
    exit 1
  fi
}

require_compose() {
  if [[ ! -d "$LEGACY_DIR" ]]; then
    echo "✗ No existe el directorio de A: $LEGACY_DIR" >&2
    exit 1
  fi
  if [[ ! -f "$COMPOSE_FILE" ]]; then
    echo "✗ No existe el compose de A: $COMPOSE_FILE" >&2
    echo "  Ajusta NAPT_LEGACY_COMPOSE si el archivo cambió de ruta." >&2
    exit 1
  fi
}

# Nombre de servicios arriba, uno por línea.
running_services() { compose ps --services --status running 2>/dev/null || true; }

is_up() { running_services | grep -qx "$1"; }

# wait_http: espera a que el sitio responda 2xx/3xx. Deja el código en HTTP_CODE.
wait_http() {
  local deadline=$((SECONDS + WAIT_TIMEOUT)) code="000"
  printf '→ Esperando %s ' "$SITE_URL"
  while (( SECONDS < deadline )); do
    code="$(curl -s -o /dev/null -m 5 -w '%{http_code}' "$SITE_URL" || true)"
    if [[ "$code" =~ ^[23] ]]; then
      printf 'OK (HTTP %s)\n' "$code"
      HTTP_CODE="$code"
      return 0
    fi
    printf '.'
    sleep 3
  done
  HTTP_CODE="${code:-000}"
  printf '\n'
  return 1
}

fail_report() {
  echo "✗ A no respondió en ${WAIT_TIMEOUT}s (último HTTP: ${HTTP_CODE})." >&2
  if [[ "$HTTP_CODE" == "000" ]]; then
    echo "  Si el nombre no resuelve, añade a /etc/hosts:" >&2
    echo "  127.0.0.1 napt-legacy.localhost" >&2
  fi
  echo "· Contenedores:" >&2
  compose ps >&2 || true
  echo "· Últimas líneas de logs:" >&2
  compose logs --no-color --tail=15 nginx php-fpm mariadb 2>&1 | tail -15 >&2 || true
  exit 1
}

report_ok() {
  echo "✓ A arriba: $SITE_URL (HTTP ${HTTP_CODE})"
  compose ps --format '  {{.Service}}: {{.Status}}'
  echo "  Adminer http://localhost:8081 · MariaDB localhost:3307"
}

require_docker

if (( PRINT_URL )); then
  echo "$SITE_URL"
  exit 0
fi

require_compose

if (( DO_DOWN )); then
  # Sin -v: el volumen napt_legacy_db conserva el dump importado.
  compose down
  echo "✓ A detenido. Volumen napt_legacy_db conservado."
  exit 0
fi

if (( ! FORCE_REBUILD )) && is_up nginx && is_up php-fpm && is_up mariadb; then
  echo "· A ya está arriba; no se reconstruye (usa --rebuild para forzar)."
  wait_http || fail_report
  report_ok
  exit 0
fi

if (( DO_BUILD )); then
  echo "→ Build de A (php-fpm amd64 + nginx)..."
  compose build
  compose up -d
else
  echo "→ Up de A sin build..."
  compose up -d --no-build
fi

wait_http || fail_report
report_ok
