#!/usr/bin/env bash
#
# Importa un dump SQL en el entorno indicado.
#
# Uso:
#   ./scripts/db-import.sh legacy <ruta-al-dump.sql>
#   ./scripts/db-import.sh next   <ruta-al-dump.sql>   # B archivado: archived/napt-next
#
# Variables opcionales:
#   DB_NAME        nombre de la base (default: wordpress_napt / napt_next)
#   DB_ROOT_PASS   password de root (default: root para legacy, ver .env para next)
#
set -euo pipefail

ENV="${1:-}"
DUMP="${2:-}"

if [[ -z "$ENV" || -z "$DUMP" ]]; then
  echo "Uso: $0 <legacy|next> <ruta-al-dump.sql>" >&2
  exit 1
fi

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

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
    ;;
  next)
    # B archivado 2026-12-16 (ADR-009); requiere rearmar el entorno si se usa.
    PROJECT_DIR="$ROOT_DIR/archived/napt-next"
    COMPOSE_FILE="$PROJECT_DIR/docker-compose.yml"
    SERVICE="mariadb"
    DB_NAME="${DB_NAME:-napt_next}"
    DB_ROOT_PASS="${DB_ROOT_PASS:-root}"
    ;;
  *)
    echo "Entorno no válido: $ENV (usa legacy o next)" >&2
    exit 1
    ;;
esac

if [[ ! -f "$COMPOSE_FILE" ]]; then
  echo "No existe el compose: $COMPOSE_FILE" >&2
  echo "¿Ya creaste el entorno $ENV?" >&2
  exit 1
fi

if [[ ! -f "$DUMP" ]]; then
  echo "No existe el dump: $DUMP" >&2
  exit 1
fi

echo "⚠️  El dump puede contener PII y credenciales. No lo compartas ni lo subas a git."
echo "Entorno: $ENV"
echo "Compose: $COMPOSE_FILE"
echo "Base:    $DB_NAME"
echo "Dump:    $DUMP"
echo
read -r -p "¿Continuar? (yes/no): " CONFIRM
if [[ "$CONFIRM" != "yes" ]]; then
  echo "Cancelado."
  exit 1
fi

echo "→ Verificando MariaDB..."
docker compose -f "$COMPOSE_FILE" ps "$SERVICE"

# MariaDB 11.4 ya no incluye `mysql`; usa `mariadb` cuando exista.
CLIENT_BIN="mysql"
if ! docker compose -f "$COMPOSE_FILE" exec -T "$SERVICE" sh -c 'command -v mysql >/dev/null 2>&1'; then
  CLIENT_BIN="mariadb"
fi

echo "→ Importando..."
docker compose -f "$COMPOSE_FILE" exec -T "$SERVICE" \
  "$CLIENT_BIN" -u root -p"$DB_ROOT_PASS" "$DB_NAME" < "$DUMP"

echo "→ Verificando tablas..."
docker compose -f "$COMPOSE_FILE" exec -T "$SERVICE" \
  "$CLIENT_BIN" -u root -p"$DB_ROOT_PASS" -N -e \
  "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB_NAME';"

echo "✓ Importación terminada."
