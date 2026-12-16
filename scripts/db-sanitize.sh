#!/usr/bin/env bash
#
# Sanitiza una base ya importada para staging.
#
# Este script NO garantiza el anonimato total. Hace lo mínimo seguro:
#   - Reemplaza el dominio de producción por el de staging.
#   - Elimina sesiones de WooCommerce y transients.
#   - Elimina envíos de Ninja Forms (PII).
#
# Uso:
#   ./scripts/db-sanitize.sh <legacy|next> <nueva-url>
#   (next = B archivado: apunta a archived/napt-next)
#
# Ejemplo:
#   ./scripts/db-sanitize.sh legacy https://staging.example.com
#
# Requiere WP-CLI dentro del entorno (servicio wp-cli o ejecutable local).
#
set -euo pipefail

ENV="${1:-}"
NEW_URL="${2:-}"

if [[ -z "$ENV" || -z "$NEW_URL" ]]; then
  echo "Uso: $0 <legacy|next> <nueva-url>" >&2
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
    DB_NAME="${DB_NAME:-wordpress_napt}"
    DB_ROOT_PASS="${DB_ROOT_PASS:-root}"
    WP_PATH="/var/www/html/public/app"
    ;;
  next)
    # B archivado 2026-12-16 (ADR-009); requiere rearmar el entorno si se usa.
    PROJECT_DIR="$ROOT_DIR/archived/napt-next"
    COMPOSE_FILE="$PROJECT_DIR/docker-compose.yml"
    DB_NAME="${DB_NAME:-napt_next}"
    DB_ROOT_PASS="${DB_ROOT_PASS:-root}"
    WP_PATH="/var/www/html/web/wp"
    ;;
  *)
    echo "Entorno no válido: $ENV (usa legacy o next)" >&2
    exit 1
    ;;
esac

echo "⚠️  Esto modificará la base $DB_NAME del entorno $ENV."
echo "   Dominio nuevo: $NEW_URL"
echo "   Asegúrate de trabajar sobre una copia, no sobre el original."
read -r -p "¿Continuar? (yes/no): " CONFIRM
if [[ "$CONFIRM" != "yes" ]]; then
  echo "Cancelado."
  exit 1
fi

if [[ "$ENV" == "next" ]]; then
  # B: WP-CLI como www-data (código read-only; solo www-data escribe en mutables).
  WP_CMD=(docker compose -f "$COMPOSE_FILE" exec -T -u www-data php-fpm wp --path="$WP_PATH")
else
  # A: se conserva el comportamiento del entorno legacy.
  WP_CMD=(docker compose -f "$COMPOSE_FILE" exec -T php-fpm wp --path="$WP_PATH" --allow-root)
fi

# MariaDB 11.4 ya no incluye `mysql`; usa `mariadb` cuando exista.
CLIENT_BIN="mysql"
if ! docker compose -f "$COMPOSE_FILE" exec -T mariadb sh -c 'command -v mysql >/dev/null 2>&1'; then
  CLIENT_BIN="mariadb"
fi

echo "→ Reemplazando dominio..."
"${WP_CMD[@]}" search-replace \
  'https://nutritionandpersonaltraining.com' "$NEW_URL" \
  --all-tables --precise

"${WP_CMD[@]}" search-replace \
  'http://nutritionandpersonaltraining.com' "$NEW_URL" \
  --all-tables --precise

echo "→ Actualizando home y siteurl..."
"${WP_CMD[@]}" option update home "$NEW_URL"
"${WP_CMD[@]}" option update siteurl "$NEW_URL"

echo "→ Limpiando sesiones y transients..."
docker compose -f "$COMPOSE_FILE" exec -T mariadb \
  "$CLIENT_BIN" -u root -p"$DB_ROOT_PASS" "$DB_NAME" <<'SQL'
DELETE FROM wp_woocommerce_sessions;
DELETE FROM wp_options WHERE option_name LIKE '_transient_%' OR option_name LIKE '_transient_timeout_%';
DELETE FROM wp_options WHERE option_name LIKE '_site_transient_%' OR option_name LIKE '_site_transient_timeout_%';
SQL

echo "→ Eliminando envíos de Ninja Forms..."
docker compose -f "$COMPOSE_FILE" exec -T mariadb \
  "$CLIENT_BIN" -u root -p"$DB_ROOT_PASS" "$DB_NAME" <<'SQL'
DELETE FROM wp_posts WHERE post_type = 'nf_sub';
DELETE FROM wp_postmeta WHERE post_id NOT IN (SELECT ID FROM wp_posts);
SQL

echo "✓ Sanitización básica terminada."
echo "⚠️  Revisa manualmente: usuarios, pedidos, comentarios, emails y direcciones."
echo "   Para anonimato completo, usa un proceso dedicado o una BD sintética."
