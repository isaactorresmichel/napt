#!/usr/bin/env bash
#
# Deploy de producción — NAPT Plan C (esqueleto C-12).
#
# NO se ejecuta en este hilo. Requiere .env.production real, dominio y TLS.
# Flujo: build → tag prod-<sha> → (opcional save/load remoto) → up -d → smoke → rollback por tag.
#
# Uso:
#   DOMAIN=example.com ./scripts/deploy-prod.sh
#   DOMAIN=example.com ./scripts/deploy-prod.sh rollback prod-<sha-anterior>
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="$ROOT_DIR/docker-compose.prod.yml"
ENV_FILE="$ROOT_DIR/.env.production"
DOMAIN="${DOMAIN:-__DOMAIN__}"
DEPLOY_HOST="${DEPLOY_HOST:-}"

die() { echo "ERROR: $*" >&2; exit 1; }

[[ -f "$ENV_FILE" ]] || die "Falta .env.production (parte de .env.production.example)."
[[ "$DOMAIN" != "__DOMAIN__" ]] || die "Define DOMAIN con el dominio real antes de desplegar."

SHA="$(git -C "$ROOT_DIR" rev-parse --short HEAD 2>/dev/null || echo local)"
TAG="prod-${SHA}"
PHP_IMAGE="napt-progressive-prod-php-fpm"
NGINX_IMAGE="napt-progressive-prod-nginx"

compose() { docker compose -f "$COMPOSE_FILE" --env-file "$ENV_FILE" "$@"; }

build_and_tag() {
  compose build
  docker tag "$PHP_IMAGE" "${TAG}-php-fpm"
  docker tag "$NGINX_IMAGE" "${TAG}-nginx"
  echo "→ Imágenes etiquetadas: ${TAG}-php-fpm / ${TAG}-nginx"
}

push_if_remote() {
  if [[ -n "$DEPLOY_HOST" ]]; then
    docker save "${TAG}-php-fpm" "${TAG}-nginx" \
      | ssh "$DEPLOY_HOST" 'docker load'
    echo "→ Imágenes cargadas en $DEPLOY_HOST"
  fi
}

start() {
  compose up -d
  echo "→ Servicios arriba"
}

smoke() {
  local base="https://${DOMAIN}"
  local code
  for path in / /es/ /shop/ /wp/wp-login.php; do
    code="$(curl -sS -o /dev/null -w '%{http_code}' "$base$path" || true)"
    echo "  $path → $code"
    [[ "$code" =~ ^(200|301|302)$ ]] || die "Smoke falló en $path ($code)"
  done
  echo "→ Smoke OK"
}

rollback() {
  local target="${1:-}"
  [[ -n "$target" ]] || die "Uso: $0 rollback prod-<sha>"
  docker tag "${target}-php-fpm" "$PHP_IMAGE"
  docker tag "${target}-nginx" "$NGINX_IMAGE"
  compose up -d
  echo "→ Rollback a $target"
}

case "${1:-deploy}" in
  deploy)
    build_and_tag
    push_if_remote
    start
    smoke
    echo "→ Deploy $TAG completo"
    ;;
  rollback)
    rollback "${2:-}"
    ;;
  *)
    die "Comando no reconocido: $1 (deploy|rollback)"
    ;;
esac
