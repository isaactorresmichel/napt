#!/usr/bin/env bash
#
# Integra las 12 fotos preparadas (napt-progressive/content/media/2026/12/) en
# la biblioteca de medios y productos/categorías del entorno local C.
#
# - No usa bind mounts: copia los JPG y el PHP a /tmp del contenedor php-fpm,
#   ejecuta el script como www-data y limpia /tmp al terminar.
# - Idempotente: reejecutar no duplica attachments ni derivadas.
# - No toca A, archived/, droplet/preview ni archivos originales.
#
# Uso: ./napt-progressive/scripts/apply-photos-2026-12.sh
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
PROG_DIR="${NAPT_PROG_DIR:-$ROOT_DIR/napt-progressive}"
MEDIA_DIR="$PROG_DIR/content/media/2026/12"
PHP_SCRIPT="$PROG_DIR/scripts/apply-photos-2026-12.php"
CONTAINER="${NAPT_PHP_CONTAINER:-napt-progressive-dev-php-fpm}"
TMP_DIR="/tmp/napt-photos-2026-12"
TMP_PHP="/tmp/apply-photos-2026-12.php"

if ! docker inspect -f '{{.State.Running}}' "$CONTAINER" 2>/dev/null | grep -q true; then
  echo "✗ El contenedor $CONTAINER no está corriendo. Levanta C con ./scripts/env-progressive.sh up" >&2
  exit 1
fi

if [ ! -f "$PHP_SCRIPT" ]; then
  echo "✗ Falta $PHP_SCRIPT" >&2
  exit 1
fi

missing=0
for f in \
  carla-multisport-running-event.jpg \
  carla-running-road-blue-kit.jpg \
  open-water-swimmer-exiting-lake.jpg \
  women-running-group-park.jpg \
  trail-runner-snowy-forest.jpg \
  runners-sunrise-grass-field.jpg \
  runner-blue-track.jpg \
  swimmer-wetsuit-open-water.jpg \
  carla-team-canada-bridge.jpg \
  carla-team-canada-bridge-portrait.jpg \
  indoor-swimming-pool-lanes.jpg \
  carla-team-canada-waterfront.jpg; do
  if [ ! -f "$MEDIA_DIR/$f" ]; then
    echo "✗ Falta medio preparado: $MEDIA_DIR/$f" >&2
    missing=1
  fi
done
if [ "$missing" -ne 0 ]; then
  exit 1
fi

cleanup() {
  docker exec "$CONTAINER" rm -rf "$TMP_DIR" "$TMP_PHP" >/dev/null 2>&1 || true
}
trap cleanup EXIT

docker exec "$CONTAINER" rm -rf "$TMP_DIR" "$TMP_PHP" >/dev/null 2>&1 || true
docker cp "$MEDIA_DIR" "$CONTAINER:$TMP_DIR" >/dev/null
docker cp "$PHP_SCRIPT" "$CONTAINER:$TMP_PHP" >/dev/null

# Verificación de sintaxis antes de tocar la BD/medios.
docker exec "$CONTAINER" php -l "$TMP_PHP" >/dev/null

# wp-cli escribe en el volumen de uploads como www-data.
docker exec -u www-data -e NAPT_PHOTOS_SRC_DIR="$TMP_DIR" "$CONTAINER" \
  wp --path=/var/www/html/web/wp eval-file "$TMP_PHP"
