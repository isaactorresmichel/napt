#!/usr/bin/env bash
#
# Deploy de producción — NAPT Plan C (C-12/F3), proyecto crayon-napt-prod.
#
# NO construye imágenes en el droplet: las imágenes `crayon-napt-php:prod-<sha>`
# y `crayon-napt-nginx:prod-<sha>` se construyen fuera (F4, estación autorizada)
# y se transfieren con tag inmutable. Este script:
#   1) valida entorno, tag `prod-<sha>` y presencia de las dos imágenes;
#   2) guarda `previous_tag` (contenedor activo o archivo de estado);
#   3) levanta el compose con `--env-file /srv/crayon/napt/.env.production`
#      sin `build:` y sin `down -v`;
#   4) ejecuta smoke exacto por ruta/estado/Location con `curl --resolve`;
#   5) permite rollback por tag inmutable sin tocar volúmenes.
#
# Uso:
#   ./scripts/deploy-prod.sh deploy prod-<sha>
#   ./scripts/deploy-prod.sh smoke
#   ./scripts/deploy-prod.sh rollback prod-<sha-anterior>
#
# Variables opcionales (sin credenciales):
#   ENV_FILE        default /srv/crayon/napt/.env.production
#   COMPOSE_FILE    default <script>/../docker-compose.prod.yml
#   STATE_FILE      default /srv/crayon/napt/backups/previous_tag
#   SMOKE_IP        IP para --resolve (default 127.0.0.1; hit local del droplet)
#   PROJECT         default crayon-napt-prod
#   DRAIN_TIMEOUT   segundos de espera entre up y smoke (default 30)
#
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
COMPOSE_FILE="${COMPOSE_FILE:-$SCRIPT_DIR/../docker-compose.prod.yml}"
ENV_FILE="${ENV_FILE:-/srv/crayon/napt/.env.production}"
STATE_FILE="${STATE_FILE:-/srv/crayon/napt/backups/previous_tag}"
PROJECT="${PROJECT:-crayon-napt-prod}"
SMOKE_IP="${SMOKE_IP:-127.0.0.1}"
DRAIN_TIMEOUT="${DRAIN_TIMEOUT:-30}"

die() { echo "ERROR: $*" >&2; exit 1; }

usage() {
  sed -n '3,30p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

require_prereqs() {
  command -v docker >/dev/null 2>&1 || die "Docker no está disponible."
  docker compose version >/dev/null 2>&1 || die "'docker compose' (v2) no está disponible."
  [[ -f "$COMPOSE_FILE" ]] || die "No existe el compose: $COMPOSE_FILE"
  [[ -f "$ENV_FILE" ]] || die "No existe el env de producción: $ENV_FILE (chmod 600, fuera de git)."
}

# Lee una clave del .env.production sin imprimir ni exportar el resto.
env_value() {
  local key="$1" value
  value="$(sed -n -E "s/^${key}=//p" "$ENV_FILE" | tail -n 1)"
  value="${value%\"}"; value="${value#\"}"
  value="${value%\'}"; value="${value#\'}"
  printf '%s' "$value"
}

require_tag() {
  local tag="$1"
  [[ -n "$tag" ]] || die "Falta el tag (uso: $0 deploy prod-<sha>)."
  [[ "$tag" == prod-* ]] || die "Tag inválido '$tag': debe ser inmutable prod-<sha> (nunca latest)."
  [[ "$tag" != "prod-latest" ]] || die "Tag inválido 'prod-latest'."
  docker image inspect "crayon-napt-php:${tag}" >/dev/null 2>&1 \
    || die "Falta la imagen local crayon-napt-php:${tag} (construir/transferir fuera del droplet)."
  docker image inspect "crayon-napt-nginx:${tag}" >/dev/null 2>&1 \
    || die "Falta la imagen local crayon-napt-nginx:${tag} (construir/transferir fuera del droplet)."
}

compose() {
  local tag="$1"; shift
  IMAGE_TAG="$tag" \
    docker compose -p "$PROJECT" -f "$COMPOSE_FILE" --env-file "$ENV_FILE" "$@"
}

current_tag() {
  local image
  image="$(docker inspect --format '{{.Config.Image}}' crayon-napt-php 2>/dev/null || true)"
  case "$image" in
    crayon-napt-php:prod-*) printf '%s' "${image#crayon-napt-php:}" ;;
    *) printf '' ;;
  esac
}

save_previous_tag() {
  local tag="$1"
  [[ -n "$tag" ]] || return 0
  mkdir -p "$(dirname "$STATE_FILE")"
  printf '%s\n' "$tag" > "$STATE_FILE"
  chmod 600 "$STATE_FILE" 2>/dev/null || true
  echo "→ previous_tag guardado: $tag"
}

# smoke_request <scheme> <port> <path> <expect_status> [expect_location]
# Valida status exacto y, si aplica, Location exacto; resuelve el dominio a
# SMOKE_IP con --resolve para probar el vhost y TLS sin depender del DNS.
smoke_request() {
  local scheme="$1" port="$2" path="$3" expect="$4" expect_loc="${5:-}"
  local domain="$6" headers code location

  headers="$(mktemp)"
  code="$(curl -sS -o /dev/null -D "$headers" -m 15 \
      --resolve "${domain}:${port}:${SMOKE_IP}" \
      "${scheme}://${domain}:${port}${path}" \
      -w '%{http_code}' || true)"

  if [[ "$code" != "$expect" ]]; then
    echo "  ✗ ${path} → HTTP ${code:-000} (esperado ${expect})" >&2
    rm -f "$headers"
    return 1
  fi

  if [[ -n "$expect_loc" ]]; then
    location="$(tr -d '\r' < "$headers" | sed -n 's/^[Ll][Oo][Cc][Aa][Tt][Ii][Oo][Nn]:[[:space:]]*//p' | tail -n 1)"
    # Normaliza Location absoluto del mismo host a ruta exacta.
    local loc_path="$location"
    if [[ "$loc_path" =~ ^https?://[^/]+(/.*)$ ]]; then
      loc_path="${BASH_REMATCH[1]}"
    fi
    if [[ "$loc_path" != "$expect_loc" ]]; then
      echo "  ✗ ${path} → Location '${location}' (esperado '${expect_loc}')" >&2
      rm -f "$headers"
      return 1
    fi
  fi

  rm -f "$headers"
  if [[ -n "$expect_loc" ]]; then
    printf '  ✓ %-26s HTTP %s → %s\n' "$path" "$code" "$expect_loc"
  else
    printf '  ✓ %-26s HTTP %s\n' "$path" "$code"
  fi
}

smoke() {
  local domain www fail=0
  domain="$(env_value DOMAIN)"
  www="$(env_value WWW_DOMAIN)"
  [[ -n "$domain" && "$domain" != "__DOMAIN__" ]] || die "DOMAIN no definido en $ENV_FILE."

  echo "Smoke exacto (--resolve ${domain}:443:${SMOKE_IP})"
  smoke_request https 443 "/" 200 "" "$domain" || fail=1
  smoke_request https 443 "/es/" 301 "/es/inicio/" "$domain" || fail=1
  smoke_request https 443 "/es/inicio/" 200 "" "$domain" || fail=1
  smoke_request https 443 "/wp/wp-login.php" 200 "" "$domain" || fail=1
  smoke_request https 443 "/wp-login.php" 301 "/wp/wp-login.php" "$domain" || fail=1
  smoke_request https 443 "/app/wp-login.php" 301 "/wp/wp-login.php" "$domain" || fail=1
  smoke_request https 443 "/content/themes/napt/main.css" 301 "/app/themes/napt/main.css" "$domain" || fail=1
  smoke_request https 443 "/app/wp-admin/" 301 "/wp/wp-admin/" "$domain" || fail=1
  smoke_request https 443 "/app/wp-admin/admin-ajax.php" 301 "/wp/wp-admin/admin-ajax.php" "$domain" || fail=1
  smoke_request https 443 "/wp/wp-admin/admin-ajax.php" 400 "" "$domain" || fail=1
  smoke_request https 443 "/es/?wc-ajax=test" 200 "" "$domain" || fail=1
  smoke_request https 443 "/info.php" 404 "" "$domain" || fail=1
  smoke_request https 443 "/dev/" 404 "" "$domain" || fail=1
  smoke_request https 443 "/xmlrpc.php" 404 "" "$domain" || fail=1
  smoke_request https 443 "/app/xmlrpc.php" 404 "" "$domain" || fail=1
  smoke_request https 443 "/robots.txt" 200 "" "$domain" || fail=1
  smoke_request https 443 "/wp-json/" 200 "" "$domain" || fail=1
  # Rank Math redirige el sitemap core de WP a /sitemap_index.xml (C-09).
  smoke_request https 443 "/sitemap_index.xml" 200 "" "$domain" || fail=1
  smoke_request https 443 "/wp-sitemap.xml" 301 "/sitemap_index.xml" "$domain" || fail=1
  if [[ -n "$www" ]]; then
    smoke_request https 443 "/" 200 "" "$www" || fail=1
  fi

  if (( fail > 0 )); then
    die "Smoke falló; revisa logs y considera rollback por tag (sin down -v)."
  fi
  echo "→ Smoke OK"
}

deploy() {
  local tag="${1:-${IMAGE_TAG:-}}" prev
  require_prereqs
  require_tag "$tag"

  prev="$(current_tag)"
  [[ -n "$prev" ]] || prev="$(cat "$STATE_FILE" 2>/dev/null || true)"

  echo "→ Deploy $tag (proyecto $PROJECT, sin build)"
  compose "$tag" up -d --no-build --remove-orphans
  save_previous_tag "${prev:-}"

  if (( DRAIN_TIMEOUT > 0 )); then
    sleep "$DRAIN_TIMEOUT"
  fi
  compose "$tag" ps
  smoke
  echo "→ Deploy $tag completo"
}

rollback() {
  local target="${1:-}"
  require_prereqs
  [[ -n "$target" ]] || target="$(cat "$STATE_FILE" 2>/dev/null || true)"
  require_tag "$target"

  echo "→ Rollback a $target (sin down -v; volúmenes y datos intactos)"
  compose "$target" up -d --no-build --remove-orphans
  if (( DRAIN_TIMEOUT > 0 )); then
    sleep "$DRAIN_TIMEOUT"
  fi
  compose "$target" ps
  smoke
  echo "→ Rollback a $target completo"
}

case "${1:-help}" in
  deploy)   shift; deploy "${1:-}" ;;
  smoke)    shift; require_prereqs; smoke ;;
  rollback) shift; rollback "${1:-}" ;;
  help|-h|--help) usage ;;
  *) usage >&2; die "Comando no reconocido: $1 (deploy|smoke|rollback|help)" ;;
esac
