#!/usr/bin/env bash
#
# Prepara los plugins que no vienen de Composer (patrón de napt-next, archivado):
#   - LayerSlider 9.0.2            ../plugins/layerslider.zip
#   - Polylang Pro 3.9.2           ../plugins/polylang-pro.zip
#   - Polylang for WooCommerce 2.3 ../plugins/polylang-wc.zip
#   - Ninja Forms 3.16.2 (free)    ../plugins/free/ninja-forms-3.16.2.zip
#   - WP Mail SMTP 4.10.5 (free)   ../plugins/free/wp-mail-smtp.4.10.5.zip
#   - Rank Math SEO 1.0.284 (free) ../plugins/seo-by-rank-math-1.0.284.zip
#   - Rank Math SEO PRO 3.0.126   ../plugins/seo-by-rank-math-pro.zip
#   - PDF Invoices & Packing Slips 6.0.1 (free)
#       ../plugins/free/woocommerce-pdf-invoices-packing-slips.zip
#   - PDF Invoices & Packing Slips PRO 2.29.0
#       ../plugins/woocommerce-pdf-ips-pro.zip
#   - WP Super Cache 3.1.7 (free)  ../plugins/free/wp-super-cache.3.1.7.zip
#   - Autoptimize 3.1.18 (free)    ../plugins/free/autoptimize.3.1.18.zip
#
# Verifica la versión de cada ZIP antes de extraerlo y escribe un manifiesto
# con versión y sha256 en web/app/plugins/.napt-plugins.txt (ignorado por git).
# No instala Polylang free y no activa nada: solo deja el contexto listo para
# `docker compose build`.
#
# Uso:
#   ./scripts/prepare-plugins.sh
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SRC_DIR="$ROOT_DIR/../plugins"
PLUGINS_DIR="$ROOT_DIR/web/app/plugins"
MANIFEST="$PLUGINS_DIR/.napt-plugins.txt"

# zip|entrypoint|folder esperado|nombre|versión esperada
SPECS=(
  "layerslider.zip|LayerSlider/layerslider.php|LayerSlider|LayerSlider|9.0.2"
  "polylang-pro.zip|polylang-pro/polylang.php|polylang-pro|Polylang Pro|3.9.2"
  "polylang-wc.zip|polylang-wc/polylang-wc.php|polylang-wc|Polylang for WooCommerce|2.3"
  "free/ninja-forms-3.16.2.zip|ninja-forms/ninja-forms.php|ninja-forms|Ninja Forms|3.16.2"
  "free/wp-mail-smtp.4.10.5.zip|wp-mail-smtp/wp_mail_smtp.php|wp-mail-smtp|WP Mail SMTP|4.10.5"
  "seo-by-rank-math-1.0.284.zip|seo-by-rank-math/rank-math.php|seo-by-rank-math|Rank Math SEO|1.0.284"
  "seo-by-rank-math-pro.zip|seo-by-rank-math-pro/rank-math-pro.php|seo-by-rank-math-pro|Rank Math SEO PRO|3.0.126"
  # D-80: PDF Invoices (free) + Professional. El entrypoint del free no lleva
  # guion entre "packing" y "slips": woocommerce-pdf-invoices-packingslips.php.
  "free/woocommerce-pdf-invoices-packing-slips.zip|woocommerce-pdf-invoices-packing-slips/woocommerce-pdf-invoices-packingslips.php|woocommerce-pdf-invoices-packing-slips|PDF Invoices & Packing Slips|6.0.1"
  "woocommerce-pdf-ips-pro.zip|woocommerce-pdf-ips-pro/woocommerce-pdf-ips-pro.php|woocommerce-pdf-ips-pro|PDF Invoices & Packing Slips PRO|2.29.0"
  "free/wp-super-cache.3.1.7.zip|wp-super-cache/wp-cache.php|wp-super-cache|WP Super Cache|3.1.7"
  "free/autoptimize.3.1.18.zip|autoptimize/autoptimize.php|autoptimize|Autoptimize|3.1.18"
)

if [[ ! -d "$SRC_DIR" ]]; then
  echo "No existe $SRC_DIR" >&2
  exit 1
fi

mkdir -p "$PLUGINS_DIR"
: > "$MANIFEST"

for spec in "${SPECS[@]}"; do
  IFS='|' read -r zip_rel entry folder name expected <<< "$spec"
  zip="$SRC_DIR/$zip_rel"

  if [[ ! -f "$zip" ]]; then
    echo "Falta el ZIP $zip. No se sustituye por otra versión." >&2
    exit 1
  fi

  # Sin tuberías con salida temprana: con `pipefail` un SIGPIPE abortaría el script.
  header="$(unzip -p "$zip" "$entry" | tr -d '\r')"
  version=""
  while IFS= read -r line; do
    if [[ "$line" == *"Version:"* ]]; then
      version="$(sed -E 's/^[[:space:]]*\*?[[:space:]]*Version:[[:space:]]*//; s/[[:space:]]+$//' <<< "$line")"
      break
    fi
  done <<< "$header"

  if [[ "$version" != "$expected" ]]; then
    echo "Versión inesperada en $(basename "$zip"): '$version' (esperada $expected)." >&2
    exit 1
  fi

  hash_line="$(shasum -a 256 "$zip")"
  hash="${hash_line%% *}"

  rm -rf "${PLUGINS_DIR:?}/$folder"
  unzip -q -o "$zip" -d "$PLUGINS_DIR"

  if [[ ! -f "$PLUGINS_DIR/$entry" ]]; then
    echo "El ZIP $zip no dejó $entry tras extraer." >&2
    exit 1
  fi

  printf '%s|%s|%s|%s\n' "$name" "$version" "$hash" "$zip_rel" >> "$MANIFEST"
  echo "  ✓ $name $version  sha256=${hash:0:12}…"
done

# D-70/S-01: Dynamic Featured Image fue retirado (About usa featured image
# nativa de napt-core). Nunca debe quedar en la imagen aunque exista de un
# build anterior.
rm -rf "$PLUGINS_DIR/dynamic-featured-image"

# Seguridad: Polylang Pro incluye el core; nunca debe convivir con el free.
if [[ -d "$PLUGINS_DIR/polylang" ]]; then
  echo "Se ha detectado plugins/polylang (free). Elimínalo: Polylang Pro ya incluye el core." >&2
  exit 1
fi

echo "✓ Plugins preparados en $PLUGINS_DIR"
echo "  Manifiesto: $MANIFEST"
