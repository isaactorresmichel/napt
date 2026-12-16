#!/usr/bin/env bash
#
# Descarga reproducible de los packs de idioma es_ES usados por C (D-64/D-67).
# Se ejecuta en el host antes del build; el Dockerfile copia `web/app/languages`
# al builder y la hornea en la imagen PHP (root:root, solo lectura).
#
# Paquetes oficiales de WordPress.org fijados a las versiones del repo:
#   - core WP 7.1.5
#   - woocommerce 11.3.1
#   - woocommerce-paypal-payments 4.2.3
#   - ninja-forms 3.16.2
#   - polylang 3.9.2
#   - wp-mail-smtp 4.10.5
#   - tema generatepress 3.6.1
#
# Nota: `polylang-pro-es_ES.*` no se publica en downloads.wordpress.org con
# ese slug/versión (HTTP 404); si el directorio local ya lo tiene (pack
# instalado en runtime), este script lo conserva. Si no existe, se avisa.
#
# Uso:
#   ./scripts/fetch-languages.sh
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LANG_DIR="$ROOT_DIR/web/app/languages"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

mkdir -p "$LANG_DIR/plugins" "$LANG_DIR/themes"

fetch_pack() {
  local url="$1" dest="$2" label="$3"
  local zip="$TMP_DIR/${label}.zip"
  if ! curl -fsSL -o "$zip" "$url"; then
    echo "✗ No se pudo descargar $label: $url" >&2
    exit 1
  fi
  unzip -q -o "$zip" -d "$dest"
  echo "  ✓ $label"
}

fetch_pack "https://downloads.wordpress.org/translation/core/7.1.5/es_ES.zip" \
  "$LANG_DIR" "core-7.1.5-es_ES"
fetch_pack "https://downloads.wordpress.org/translation/plugin/woocommerce/11.3.1/es_ES.zip" \
  "$LANG_DIR/plugins" "woocommerce-11.3.1-es_ES"
fetch_pack "https://downloads.wordpress.org/translation/plugin/woocommerce-paypal-payments/4.2.3/es_ES.zip" \
  "$LANG_DIR/plugins" "woocommerce-paypal-payments-4.2.3-es_ES"
fetch_pack "https://downloads.wordpress.org/translation/plugin/ninja-forms/3.16.2/es_ES.zip" \
  "$LANG_DIR/plugins" "ninja-forms-3.16.2-es_ES"
fetch_pack "https://downloads.wordpress.org/translation/plugin/polylang/3.9.2/es_ES.zip" \
  "$LANG_DIR/plugins" "polylang-3.9.2-es_ES"
fetch_pack "https://downloads.wordpress.org/translation/plugin/wp-mail-smtp/4.10.5/es_ES.zip" \
  "$LANG_DIR/plugins" "wp-mail-smtp-4.10.5-es_ES"
fetch_pack "https://downloads.wordpress.org/translation/theme/generatepress/3.6.1/es_ES.zip" \
  "$LANG_DIR/themes" "generatepress-3.6.1-es_ES"

# Packs que no están en WordPress.org: avisar si faltan al reproducir en limpio.
for f in es_ES.mo admin-es_ES.mo; do
  [[ -f "$LANG_DIR/$f" ]] || { echo "✗ Falta $LANG_DIR/$f tras la descarga." >&2; exit 1; }
done
if [[ ! -f "$LANG_DIR/plugins/polylang-pro-es_ES.mo" ]]; then
  echo "⚠ Falta plugins/polylang-pro-es_ES.mo (no está en WP.org con ese slug/versión)." >&2
  echo "  Copia el pack desde el entorno local que lo tenga instalado antes del build." >&2
fi

echo "✓ Packs es_ES en $LANG_DIR"
