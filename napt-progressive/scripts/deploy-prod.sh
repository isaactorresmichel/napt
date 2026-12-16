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
#   4) purga la caché de página/CSS (volumen crayon-napt-cache) antes del smoke;
#   5) ejecuta smoke exacto por ruta/estado/Location con `curl --resolve`;
#   6) permite rollback por tag inmutable sin tocar volúmenes (purga la caché
#      antes del smoke).
#
# Preview protegido (D-82): si PREVIEW_PROTECT=1 en el env file, el smoke
# exige `SMOKE_AUTH_NETRC`, ejecuta la matriz autenticada con
# `curl --netrc-file` (nunca `-u` en argv) y comprueba SIN credenciales que
# las rutas de contenido respondan 401 + WWW-Authenticate: Basic, además de
# `X-Robots-Tag: noindex, nofollow` y `/robots.txt` con `Disallow: /`.
# Con PREVIEW_PROTECT=0/ausente valida la rama pública sin auth ni noindex.
#
# Uso:
#   ./scripts/deploy-prod.sh deploy prod-<sha>
#   ./scripts/deploy-prod.sh smoke
#   ./scripts/deploy-prod.sh rollback prod-<sha-anterior>
#
# Variables opcionales (sin credenciales en el repo):
#   ENV_FILE          default /srv/crayon/napt/.env.production
#   COMPOSE_FILE      default <script>/../docker-compose.prod.yml
#   STATE_FILE        default /srv/crayon/napt/backups/previous_tag
#   SMOKE_IP          IP para --resolve (default 127.0.0.1; hit local del droplet)
#   PROJECT           default crayon-napt-prod
#   DRAIN_TIMEOUT     segundos de espera entre up y smoke (default 30)
#   SMOKE_AUTH_NETRC  default /srv/crayon/napt/secrets/smoke.netrc
#                     netrc (chmod 600, fuera del repo) con
#                     `machine <DOMAIN> login <user> password <pass>`;
#                     obligatorio si PREVIEW_PROTECT=1.
#   SMOKE_NO_AUTH     default 0; 1 = solo diagnóstico: omite el netrc (el
#                     smoke de preview protegido fallará con 401).
#
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
COMPOSE_FILE="${COMPOSE_FILE:-$SCRIPT_DIR/../docker-compose.prod.yml}"
ENV_FILE="${ENV_FILE:-/srv/crayon/napt/.env.production}"
STATE_FILE="${STATE_FILE:-/srv/crayon/napt/backups/previous_tag}"
PROJECT="${PROJECT:-crayon-napt-prod}"
SMOKE_IP="${SMOKE_IP:-127.0.0.1}"
DRAIN_TIMEOUT="${DRAIN_TIMEOUT:-30}"
SMOKE_AUTH_NETRC="${SMOKE_AUTH_NETRC:-/srv/crayon/napt/secrets/smoke.netrc}"
SMOKE_NO_AUTH="${SMOKE_NO_AUTH:-0}"
PREVIEW_PROTECT_ACTIVE="0"

die() { echo "ERROR: $*" >&2; exit 1; }

usage() {
  awk 'NR > 2 { if ($0 ~ /^set -euo/) exit; sub(/^# ?/, ""); print }' "${BASH_SOURCE[0]}"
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

# Ejecuta curl usando --netrc-file cuando el preview está protegido y no se
# pidió el modo diagnóstico SMOKE_NO_AUTH=1 (nunca `-u` en argv).
smoke_curl() {
  local use_auth="$1"; shift
  if [[ "$use_auth" == "1" && "$PREVIEW_PROTECT_ACTIVE" == "1" && "$SMOKE_NO_AUTH" != "1" ]]; then
    curl --netrc-file "$SMOKE_AUTH_NETRC" "$@"
  else
    curl "$@"
  fi
}

require_smoke_netrc() {
  local mode
  [[ "$PREVIEW_PROTECT_ACTIVE" == "1" ]] || return 0
  if [[ "$SMOKE_NO_AUTH" == "1" ]]; then
    echo "AVISO: SMOKE_NO_AUTH=1 (solo diagnóstico); se omiten credenciales y la matriz puede fallar con 401." >&2
    return 0
  fi
  [[ -f "$SMOKE_AUTH_NETRC" ]] || die "PREVIEW_PROTECT=1 requiere SMOKE_AUTH_NETRC: no existe '$SMOKE_AUTH_NETRC' (crear netrc chmod 600 fuera del repo con 'machine <DOMAIN> login <user> password <pass>')."
  [[ -r "$SMOKE_AUTH_NETRC" ]] || die "SMOKE_AUTH_NETRC='$SMOKE_AUTH_NETRC' no es legible."
  mode="$(stat -c '%a' "$SMOKE_AUTH_NETRC" 2>/dev/null || stat -f '%Lp' "$SMOKE_AUTH_NETRC" 2>/dev/null || true)"
  if [[ -n "$mode" && "$mode" != "600" && "$mode" != "400" ]]; then
    die "SMOKE_AUTH_NETRC='$SMOKE_AUTH_NETRC' debe tener permisos 600 (actual $mode)."
  fi
}

# Si todavía no hay certificado válido en 443, el fallo de curl sería opaco;
# se traduce a un mensaje claro con la acción esperada.
check_tls() {
  local domain="$1" err
  if ! err="$(curl -sS -o /dev/null -m 15 \
      --resolve "${domain}:443:${SMOKE_IP}" \
      "https://${domain}:443/nginx-health" 2>&1)"; then
    echo "ERROR: TLS no disponible para ${domain}:443 (${SMOKE_IP})." >&2
    echo "  Detalle: ${err}" >&2
    echo "  Si el certificado aún no se emitió, ejecuta primero la emisión HTTP-01" >&2
    echo "  (servicio crayon-napt-certbot, perfil tls) y reintenta el smoke." >&2
    return 1
  fi
}

# Petición sin credenciales a una ruta de contenido: debe responder 401 con
# WWW-Authenticate: Basic cuando PREVIEW_PROTECT=1.
smoke_unauth_basic() {
  local path="$1" domain="$2" headers code auth
  headers="$(mktemp)"
  code="$(curl -sS -o /dev/null -D "$headers" -m 15 \
      --resolve "${domain}:443:${SMOKE_IP}" \
      "https://${domain}:443${path}" \
      -w '%{http_code}' || true)"
  auth="$(tr -d '\r' < "$headers" | sed -n 's/^[Ww][Ww][Ww]-[Aa][Uu][Tt][Hh][Ee][Nn][Tt][Ii][Cc][Aa][Tt][Ee]:[[:space:]]*//p' | tail -n 1)"
  rm -f "$headers"
  if [[ "$code" != "401" ]]; then
    echo "  ✗ (sin auth) ${path} → HTTP ${code:-000} (esperado 401)" >&2
    return 1
  fi
  if ! printf '%s' "$auth" | grep -qi '^Basic'; then
    echo "  ✗ (sin auth) ${path} → WWW-Authenticate '${auth}' (esperado Basic)" >&2
    return 1
  fi
  printf '  ✓ (sin auth) %-18s HTTP 401 + WWW-Authenticate: Basic\n' "$path"
}

# PREVIEW_PROTECT=1: X-Robots-Tag noindex, nofollow y robots.txt con Disallow: /.
smoke_preview_checks() {
  local domain="$1" headers tag norm robots
  headers="$(mktemp)"
  smoke_curl 1 -sS -o /dev/null -D "$headers" -m 15 \
    --resolve "${domain}:443:${SMOKE_IP}" \
    "https://${domain}:443/" || true
  tag="$(tr -d '\r' < "$headers" | sed -n 's/^[Xx]-[Rr]obots-[Tt]ag:[[:space:]]*//p' | tail -n 1)"
  rm -f "$headers"
  norm="$(printf '%s' "$tag" | tr -d ' ' | tr '[:upper:]' '[:lower:]')"
  if [[ "$norm" != "noindex,nofollow" ]]; then
    echo "  ✗ X-Robots-Tag '${tag}' (esperado 'noindex, nofollow')" >&2
    return 1
  fi
  printf '  ✓ X-Robots-Tag: noindex, nofollow\n'

  robots="$(smoke_curl 1 -sS -m 15 \
      --resolve "${domain}:443:${SMOKE_IP}" \
      "https://${domain}:443/robots.txt" || true)"
  if ! printf '%s\n' "$robots" | grep -Eq '^Disallow: /[[:space:]]*$'; then
    echo "  ✗ /robots.txt no contiene 'Disallow: /' en preview protegido" >&2
    return 1
  fi
  printf '  ✓ /robots.txt con Disallow: /\n'
}

# PREVIEW_PROTECT=0/ausente: / responde 200 sin auth y sin X-Robots-Tag noindex.
smoke_public_checks() {
  local domain="$1" headers code tag norm
  headers="$(mktemp)"
  code="$(curl -sS -o /dev/null -D "$headers" -m 15 \
      --resolve "${domain}:443:${SMOKE_IP}" \
      "https://${domain}:443/" \
      -w '%{http_code}' || true)"
  tag="$(tr -d '\r' < "$headers" | sed -n 's/^[Xx]-[Rr]obots-[Tt]ag:[[:space:]]*//p' | tail -n 1)"
  rm -f "$headers"
  if [[ "$code" != "200" ]]; then
    echo "  ✗ (sin auth) / → HTTP ${code:-000} (esperado 200 en rama pública)" >&2
    return 1
  fi
  norm="$(printf '%s' "$tag" | tr '[:upper:]' '[:lower:]')"
  if [[ "$norm" == *noindex* || "$norm" == *nofollow* ]]; then
    echo "  ✗ X-Robots-Tag '${tag}' no debe estar activo con PREVIEW_PROTECT=0" >&2
    return 1
  fi
  printf '  ✓ Rama pública: / sin auth HTTP 200 y sin X-Robots-Tag noindex\n'
}

# Purga la caché de WP Super Cache y Autoptimize (volumen crayon-napt-cache)
# tras cambiar de tag y antes del smoke: evita servir HTML/CSS de la versión
# anterior. No toca BD ni uploads.
purge_cache() {
  local tag="$1"
  echo "→ Purga de caché (volumen crayon-napt-cache)"
  if ! compose "$tag" exec -T crayon-napt-php \
      sh -lc 'find /var/www/html/web/app/cache -mindepth 1 -maxdepth 1 -exec rm -rf {} +'; then
    die "No se pudo purgar la caché (crayon-napt-cache); se aborta antes del smoke."
  fi
  echo "  ✓ caché purgada"
}

# smoke_request <scheme> <port> <path> <expect_status> [expect_location]
# Valida status exacto y, si aplica, Location exacto; resuelve el dominio a
# SMOKE_IP con --resolve para probar el vhost y TLS sin depender del DNS.
smoke_request() {
  local scheme="$1" port="$2" path="$3" expect="$4" expect_loc="${5:-}"
  local domain="$6" headers code location

  headers="$(mktemp)"
  code="$(smoke_curl 1 -sS -o /dev/null -D "$headers" -m 15 \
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

  PREVIEW_PROTECT_ACTIVE="$(env_value PREVIEW_PROTECT)"
  [[ "$PREVIEW_PROTECT_ACTIVE" == "1" ]] || PREVIEW_PROTECT_ACTIVE="0"
  require_smoke_netrc
  if [[ "$PREVIEW_PROTECT_ACTIVE" == "1" ]]; then
    echo "Modo preview protegido (PREVIEW_PROTECT=1): matriz con --netrc-file y comprobación sin credenciales"
  else
    echo "Modo público (PREVIEW_PROTECT=0/ausente): sin basic auth ni noindex"
  fi

  check_tls "$domain" || exit 1
  if [[ -n "$www" ]]; then
    check_tls "$www" || exit 1
  fi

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

  if [[ "$PREVIEW_PROTECT_ACTIVE" == "1" ]]; then
    # Las reglas `return` (redirects/bloqueos) no pasan por auth_basic; solo
    # las rutas de contenido deben exigir 401 uniforme sin credenciales.
    echo "Comprobación sin credenciales (401 + WWW-Authenticate: Basic)"
    smoke_unauth_basic "/" "$domain" || fail=1
    smoke_unauth_basic "/es/inicio/" "$domain" || fail=1
    smoke_unauth_basic "/wp/wp-login.php" "$domain" || fail=1
    smoke_unauth_basic "/wp-json/" "$domain" || fail=1
    smoke_unauth_basic "/sitemap_index.xml" "$domain" || fail=1
    smoke_unauth_basic "/es/?wc-ajax=test" "$domain" || fail=1
    echo "Comprobación D-82 (noindex + robots)"
    smoke_preview_checks "$domain" || fail=1
  else
    smoke_public_checks "$domain" || fail=1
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
  purge_cache "$tag"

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
  purge_cache "$target"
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
