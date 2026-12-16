#!/usr/bin/env bash
#
# Gestiona el entorno local del Plan C (napt-progressive, Bedrock + GeneratePress).
#
# Código horneado en las imágenes (sin bind mounts): si cambia código hay que
# reconstruir; `up` NO construye salvo `--build`. `.env` no se lee ni se imprime
# desde aquí, solo se comprueba que exista.
#
# Uso:
#   ./scripts/env-progressive.sh up [--build]   # up sin build (--build opt-in)
#   ./scripts/env-progressive.sh down           # detiene sin borrar volúmenes
#   ./scripts/env-progressive.sh status         # solo lectura: estado/HTTP/binds
#   ./scripts/env-progressive.sh smoke          # delega en scripts/smoke-test.sh
#   ./scripts/env-progressive.sh url            # imprime la URL y sale
#   ./scripts/env-progressive.sh help           # esta ayuda
#
# Variables opcionales:
#   NAPT_PROG_DIR      directorio del Plan C (default: <workspace>/napt-progressive)
#   NAPT_PROG_COMPOSE  compose (default: <napt-progressive>/docker-compose.yml)
#   NAPT_PROG_URL      URL del sitio (default: http://napt-progressive.localhost:8100)
#   WAIT_TIMEOUT       segundos de espera al arrancar (default: 120)
#
# Códigos de salida: 0 ok · 1 prerequisito/daemon · 2 uso · 3 drift ·
# 4 timeout/HTTP. Nunca usa `down -v`, no toca A ni importa/exporta BD.
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROG_DIR="${NAPT_PROG_DIR:-$ROOT_DIR/napt-progressive}"
COMPOSE_FILE="${NAPT_PROG_COMPOSE:-$PROG_DIR/docker-compose.yml}"
SITE_URL="${NAPT_PROG_URL:-http://napt-progressive.localhost:8100}"
WAIT_TIMEOUT="${WAIT_TIMEOUT:-120}"

ADMINER_URL="${NAPT_PROG_ADMINER_URL:-http://localhost:8101}"
MAILPIT_URL="${NAPT_PROG_MAILPIT_URL:-http://localhost:8026}"

DB_VOLUME="napt_progressive_dev_db"
UPLOADS_VOLUME="napt_progressive_dev_uploads"

usage() {
  sed -n '3,24p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

die() { local code="$1"; shift; echo "✗ $*" >&2; exit "$code"; }
warn() { echo "⚠ $*" >&2; }

compose() { docker compose -f "$COMPOSE_FILE" "$@"; }

# --- Guards ----------------------------------------------------------------

site_host() {
  local h="${SITE_URL#*://}"
  printf '%s' "${h%%[:/]*}"
}

require_docker() {
  if ! command -v docker >/dev/null 2>&1; then
    die 1 "Docker no está instalado o no está en PATH."
  fi
  if ! docker compose version >/dev/null 2>&1; then
    die 1 "'docker compose' (v2) no está disponible."
  fi
  if ! docker info >/dev/null 2>&1; then
    die 1 "El daemon de Docker no responde. ¿Docker Desktop está corriendo?"
  fi
}

require_files() {
  if [[ ! -d "$PROG_DIR" ]]; then
    die 1 "No existe el directorio del Plan C: $PROG_DIR"
  fi
  if [[ ! -f "$COMPOSE_FILE" ]]; then
    die 1 "No existe el compose del Plan C: $COMPOSE_FILE"
  fi
  if [[ ! -f "$PROG_DIR/.env" ]]; then
    echo "✗ Falta $PROG_DIR/.env (el compose lo requiere)." >&2
    echo "  Créalo desde .env.example y ajusta DB_* y salts." >&2
    exit 1
  fi
}

require_host() {
  local host
  host="$(site_host)"
  if command -v getent >/dev/null 2>&1; then
    getent hosts "$host" >/dev/null 2>&1 && return 0
  elif command -v dscacheutil >/dev/null 2>&1; then
    dscacheutil -q host -a name "$host" 2>/dev/null | grep -q 'ip_address' && return 0
  elif command -v python3 >/dev/null 2>&1; then
    python3 -c 'import socket,sys; socket.gethostbyname(sys.argv[1])' "$host" >/dev/null 2>&1 && return 0
  fi
  die 1 "El host '$host' no resuelve. Añade a /etc/hosts: 127.0.0.1 $host"
}

# --- Helpers ---------------------------------------------------------------

http_code() { curl -s -o /dev/null -m 5 -w '%{http_code}' "$1" 2>/dev/null || true; }

wait_http() {
  local deadline=$((SECONDS + WAIT_TIMEOUT)) code="000"
  printf '→ Esperando %s ' "$SITE_URL"
  while (( SECONDS < deadline )); do
    code="$(http_code "$SITE_URL")"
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

# Snapshot estable de A (nombres + estado) para detectar drift.
snapshot_a() {
  docker ps --filter name=napt-legacy --format '{{.Names}} {{.Status}}' 2>/dev/null | LC_ALL=C sort || true
}

running_services() { compose ps --services --status running 2>/dev/null || true; }

# check_url <url> <label> <mode: 2xx | 2xx-or-3xx | 200>
check_url() {
  local url="$1" label="$2" mode="${3:-200}" code
  code="$(curl -s -o /dev/null -m 8 -w '%{http_code}' "$url" 2>/dev/null || true)"
  case "$mode" in
    2xx)        [[ "$code" =~ ^2 ]] && { printf '  ✓ %-24s %s HTTP %s\n' "$label" "$url" "$code"; return 0; } ;;
    2xx-or-3xx) [[ "$code" =~ ^[23] ]] && { printf '  ✓ %-24s %s HTTP %s\n' "$label" "$url" "$code"; return 0; } ;;
    *)          [[ "$code" == "200" ]] && { printf '  ✓ %-24s %s HTTP %s\n' "$label" "$url" "$code"; return 0; } ;;
  esac
  printf '  ✗ %-24s %s HTTP %s\n' "$label" "$url" "${code:-000}" >&2
  return 1
}

# check_bind <servicio> <puerto-contenedor>: falla si publica fuera de loopback.
check_bind() {
  local svc="$1" port="$2" bind host
  bind="$(compose port "$svc" "$port" 2>/dev/null | head -1 || true)"
  if [[ -z "$bind" ]]; then
    printf '  ⚠ %-24s sin publicación\n' "$svc:$port" >&2
    return 1
  fi
  host="${bind%:*}"
  case "$host" in
    127.0.0.1|\[::1\])
      printf '  ✓ %-24s %s\n' "$svc:$port" "$bind"
      ;;
    *)
      printf '  ⚠ %-24s %s (no loopback)\n' "$svc:$port" "$bind" >&2
      return 1
      ;;
  esac
}

# --- Subcomandos -----------------------------------------------------------

cmd_up() {
  local build=0
  while (( $# > 0 )); do
    case "$1" in
      --build) build=1 ;;
      -h|--help) usage; exit 0 ;;
      *) usage >&2; die 2 "Opción no válida: $1" ;;
    esac
    shift
  done

  require_docker
  require_files
  require_host

  local before after
  before="$(snapshot_a)"

  if (( build )); then
    echo "→ Build del Plan C..."
    compose build
    compose up -d
  else
    echo "→ Up del Plan C sin build (usa 'up --build' para reconstruir)..."
    compose up -d --no-build
  fi

  if ! wait_http; then
    echo "✗ El Plan C no respondió en ${WAIT_TIMEOUT}s (último HTTP: ${HTTP_CODE})." >&2
    compose ps >&2 || true
    echo "· Últimas líneas de logs:" >&2
    compose logs --no-color --tail=15 nginx php-fpm mariadb 2>&1 | tail -15 >&2 || true
    exit 4
  fi

  compose ps --format '  {{.Service}}: {{.Status}}' || true

  after="$(snapshot_a)"
  if [[ "$before" != "$after" ]]; then
    echo "✗ Drift: los contenedores de A cambiaron durante el arranque." >&2
    echo "  Antes: ${before:-<vacío>}" >&2
    echo "  Después: ${after:-<vacío>}" >&2
    exit 3
  fi

  echo "✓ Plan C arriba: $SITE_URL (HTTP ${HTTP_CODE})"
  echo "  Adminer $ADMINER_URL · Mailpit $MAILPIT_URL"
}

cmd_down() {
  require_docker
  require_files

  # Sin -v: se conservan napt_progressive_dev_db y napt_progressive_dev_uploads.
  compose down

  local vols v missing=0
  vols="$(docker volume ls --format '{{.Name}}' 2>/dev/null || true)"
  for v in "$DB_VOLUME" "$UPLOADS_VOLUME"; do
    if grep -qx "$v" <<<"$vols"; then
      printf '  ✓ volumen conservado: %s\n' "$v"
    else
      printf '  ✗ volumen ausente: %s\n' "$v" >&2
      missing=1
    fi
  done

  if (( missing > 0 )); then
    die 3 "Faltan volúmenes del Plan C; no continúes sin revisar."
  fi
  echo "✓ Plan C detenido (volúmenes de BD y uploads conservados)."
}

cmd_status() {
  require_docker
  require_files
  require_host

  local drift=0 httpfail=0 svcs running s

  echo "· Servicios"
  compose ps --format '  {{.Service}}: {{.State}} ({{.Status}})' 2>/dev/null || true

  svcs="$(compose config --services 2>/dev/null || true)"
  running="$(running_services)"
  for s in $svcs; do
    if ! grep -qx "$s" <<<"$running"; then
      printf '  ✗ ausente: %s\n' "$s" >&2
      drift=1
    fi
  done

  echo
  echo "· HTTP"
  check_url "$SITE_URL/" "home" "2xx-or-3xx" || httpfail=1
  check_url "$SITE_URL/wp/wp-login.php" "login" "200" || httpfail=1
  check_url "$SITE_URL/wp-json/" "REST API" "200" || httpfail=1
  check_url "$ADMINER_URL/" "Adminer" "2xx-or-3xx" || httpfail=1
  check_url "$MAILPIT_URL/" "Mailpit" "2xx-or-3xx" || httpfail=1

  echo
  echo "· Publicación de puertos"
  check_bind nginx 80 || drift=1
  check_bind adminer 8080 || drift=1
  check_bind mariadb 3306 || drift=1
  check_bind mailpit 8025 || drift=1
  check_bind mailpit 1025 || drift=1

  echo
  if (( drift > 0 )); then
    warn "Drift de puertos/servicios. El script no modifica el compose."
    warn "Remedio (pendiente de confirmación): publicar solo en loopback, p. ej."
    warn "  nginx \"127.0.0.1:8100:80\", adminer \"127.0.0.1:8101:8080\","
    warn "  mariadb \"127.0.0.1:3309:3306\", mailpit \"127.0.0.1:8026:8025\" y \"127.0.0.1:1026:1025\"."
  fi
  if (( httpfail > 0 )); then
    exit 4
  fi
  if (( drift > 0 )); then
    exit 3
  fi
  echo "✓ Plan C sano: servicios arriba, HTTP OK y puertos solo en loopback."
}

cmd_smoke() {
  require_docker
  require_files
  require_host
  # Cero lógica duplicada: misma suite que A y B.
  exec "$ROOT_DIR/scripts/smoke-test.sh" "$SITE_URL"
}

# --- Dispatch --------------------------------------------------------------

case "${1:-help}" in
  up)      shift; cmd_up "$@" ;;
  down)    shift; cmd_down "$@" ;;
  status)  shift; cmd_status "$@" ;;
  smoke)   shift; cmd_smoke "$@" ;;
  url)     echo "$SITE_URL" ;;
  help|-h|--help) usage; exit 0 ;;
  *)
    usage >&2
    exit 2
    ;;
esac
