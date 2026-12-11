#!/usr/bin/env bash
#
# Levanta el entorno B (napt-next) en local.
#
# Código horneado en las imágenes (sin bind mounts): si cambia código hay que
# reconstruir. `.env` no se lee ni se imprime desde aquí; solo se comprueba que
# exista, porque el compose lo requiere.
#
# Uso:
#   ./scripts/env-b-up.sh              # build + up (por defecto)
#   ./scripts/env-b-up.sh --no-build   # up sin build (imágenes existentes)
#   ./scripts/env-b-up.sh --rebuild    # build + up aunque ya esté arriba
#   ./scripts/env-b-up.sh --down       # detiene el stack (conserva BD y uploads)
#   ./scripts/env-b-up.sh --url        # imprime la URL y sale (alias: --print)
#   ./scripts/env-b-up.sh --help
#
# Variables opcionales:
#   NAPT_NEXT_DIR      directorio de B (default: <workspace>/napt-next)
#   NAPT_NEXT_COMPOSE  compose (default: <napt-next>/docker-compose.yml)
#   NAPT_NEXT_URL      URL del sitio (default: http://napt-next.localhost:8090)
#   WAIT_TIMEOUT       segundos de espera al arrancar (default: 120)
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
NEXT_DIR="${NAPT_NEXT_DIR:-$ROOT_DIR/napt-next}"
COMPOSE_FILE="${NAPT_NEXT_COMPOSE:-$NEXT_DIR/docker-compose.yml}"
SITE_URL="${NAPT_NEXT_URL:-http://napt-next.localhost:8090}"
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
  if [[ ! -d "$NEXT_DIR" ]]; then
    echo "✗ No existe el directorio de B: $NEXT_DIR" >&2
    exit 1
  fi
  if [[ ! -f "$COMPOSE_FILE" ]]; then
    echo "✗ No existe el compose de B: $COMPOSE_FILE" >&2
    exit 1
  fi
  if [[ ! -f "$NEXT_DIR/.env" ]]; then
    echo "✗ Falta $NEXT_DIR/.env (el compose lo requiere)." >&2
    echo "  Créalo desde .env.example y ajusta DB_* y salts." >&2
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
  echo "✗ B no respondió en ${WAIT_TIMEOUT}s (último HTTP: ${HTTP_CODE})." >&2
  if [[ "$HTTP_CODE" == "000" ]]; then
    echo "  Si el nombre no resuelve, añade a /etc/hosts:" >&2
    echo "  127.0.0.1 napt-next.localhost" >&2
  fi
  echo "· Contenedores:" >&2
  compose ps >&2 || true
  echo "· Últimas líneas de logs:" >&2
  compose logs --no-color --tail=15 nginx php-fpm mariadb 2>&1 | tail -15 >&2 || true
  exit 1
}

report_ok() {
  echo "✓ B arriba: $SITE_URL (HTTP ${HTTP_CODE})"
  compose ps --format '  {{.Service}}: {{.Status}}'
  echo "  Adminer http://localhost:8091 · Mailpit http://localhost:8025"
}

require_docker

if (( PRINT_URL )); then
  echo "$SITE_URL"
  exit 0
fi

require_compose

if (( DO_DOWN )); then
  # Sin -v: se conservan napt_next_db y napt_next_uploads.
  compose down
  echo "✓ B detenido. Volúmenes napt_next_db y napt_next_uploads conservados."
  exit 0
fi

if (( ! FORCE_REBUILD )) && is_up nginx && is_up php-fpm && is_up mariadb; then
  echo "· B ya está arriba; no se reconstruye (usa --rebuild para forzar)."
  wait_http || fail_report
  report_ok
  exit 0
fi

if (( DO_BUILD )); then
  echo "→ Build de B (stages php y nginx)..."
  compose build
  compose up -d
else
  echo "→ Up de B sin build..."
  compose up -d --no-build
fi

wait_http || fail_report
report_ok
