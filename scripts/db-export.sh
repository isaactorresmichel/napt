#!/usr/bin/env bash
#
# Exporta la base de datos del entorno indicado a un archivo con fecha.
#
# Uso:
#   ./scripts/db-export.sh legacy
#   ./scripts/db-export.sh next   # B archivado: apunta a archived/napt-next
#
# Variables opcionales:
#   DB_NAME        nombre de la base
#   DB_ROOT_PASS   password de root
#
set -euo pipefail

ENV="${1:-}"
if [[ -z "$ENV" ]]; then
  echo "Uso: $0 <legacy|next>" >&2
  exit 1
fi

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STAMP="$(date +%Y%m%d-%H%M%S)"

case "$ENV" in
  legacy)
    PROJECT_DIR="$ROOT_DIR/napt-legacy"
    if [[ -f "$PROJECT_DIR/.docker/docker-compose.local.yml" ]]; then
      COMPOSE_FILE="$PROJECT_DIR/.docker/docker-compose.local.yml"
    else
      COMPOSE_FILE="$PROJECT_DIR/.docker/docker-compose-services.yml"
    fi
    SERVICE="mariadb"
    DB_NAME="${DB_NAME:-wordpress_napt}"
    DB_ROOT_PASS="${DB_ROOT_PASS:-root}"
    OUT_DIR="$PROJECT_DIR/db/dumps"
    ;;
  next)
    # B archivado 2026-12-16 (ADR-009); requiere rearmar el entorno si se usa.
    PROJECT_DIR="$ROOT_DIR/archived/napt-next"
    COMPOSE_FILE="$PROJECT_DIR/docker-compose.yml"
    SERVICE="mariadb"
    DB_NAME="${DB_NAME:-napt_next}"
    DB_ROOT_PASS="${DB_ROOT_PASS:-root}"
    OUT_DIR="$PROJECT_DIR/db/dumps"
    ;;
  *)
    echo "Entorno no válido: $ENV (usa legacy o next)" >&2
    exit 1
    ;;
esac

if [[ ! -f "$COMPOSE_FILE" ]]; then
  echo "No existe el compose: $COMPOSE_FILE" >&2
  exit 1
fi

mkdir -p "$OUT_DIR"
OUT="$OUT_DIR/${ENV}-${STAMP}.sql"

# MariaDB 11.4 ya no incluye `mysqldump`; usa `mariadb-dump` cuando exista.
DUMP_BIN="mysqldump"
if ! docker compose -f "$COMPOSE_FILE" exec -T "$SERVICE" sh -c 'command -v mysqldump >/dev/null 2>&1'; then
  DUMP_BIN="mariadb-dump"
fi

echo "→ Exportando $DB_NAME con $DUMP_BIN..."
docker compose -f "$COMPOSE_FILE" exec -T "$SERVICE" \
  "$DUMP_BIN" -u root -p"$DB_ROOT_PASS" \
  --single-transaction --quick --default-character-set=utf8mb4 \
  "$DB_NAME" > "$OUT"

SIZE="$(du -h "$OUT" | cut -f1)"
HASH="$(shasum -a 256 "$OUT" | cut -d' ' -f1)"

echo "✓ Exportado: $OUT"
echo "  Tamaño:  $SIZE"
echo "  SHA-256: $HASH"
echo
echo "⚠️  Contiene PII y posibles credenciales. No commitear."
