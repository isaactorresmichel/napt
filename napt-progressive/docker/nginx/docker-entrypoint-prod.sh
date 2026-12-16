#!/bin/sh
#
# Entrypoint de nginx de producción (C-12/F3).
# Sin bind mounts: la configuración, plantillas y web viven en la imagen; el
# certificado y el webroot ACME viven en volúmenes nombrados.
#
# Al arrancar:
#   - sin certificado -> renderiza prod-http.conf (HTTP-only, sin 301 ni HSTS).
#   - con certificado -> renderiza prod-https.conf (HTTPS + redirect HTTP->HTTPS).
# En segundo plano vigila la emisión/renovación (volumen crayon-napt-certs) y
# recarga nginx cuando cambia el modo o el certificado.
#
set -eu

DOMAIN="${DOMAIN:?DOMAIN es obligatorio (viene de .env.production via --env-file)}"
WWW_DOMAIN="${WWW_DOMAIN:-}"
HSTS_MAX_AGE="${HSTS_MAX_AGE:-}"

CERT="/etc/letsencrypt/live/${DOMAIN}/fullchain.pem"
KEY="/etc/letsencrypt/live/${DOMAIN}/privkey.pem"
TEMPLATE_DIR="/etc/nginx/napt-templates"
ACTIVE="/etc/nginx/conf.d/default.conf"

if [ -n "$WWW_DOMAIN" ]; then
  SERVER_NAMES="${DOMAIN} ${WWW_DOMAIN}"
else
  SERVER_NAMES="${DOMAIN}"
fi

mkdir -p /var/www/certbot /etc/nginx/conf.d

cert_present() {
  [ -s "$CERT" ] && [ -s "$KEY" ]
}

cert_stamp() {
  stat -c '%Y' "$CERT" 2>/dev/null || echo 0
}

render() {
  mode="$1"
  hsts=""
  if [ "$mode" = "https" ] && [ -n "$HSTS_MAX_AGE" ]; then
    hsts="add_header Strict-Transport-Security \"max-age=${HSTS_MAX_AGE}\" always;"
  fi
  case "$mode" in
    https) tpl="${TEMPLATE_DIR}/prod-https.conf" ;;
    *)     tpl="${TEMPLATE_DIR}/prod-http.conf" ;;
  esac
  tmp="${ACTIVE}.tmp"
  sed \
    -e "s|__SERVER_NAMES__|${SERVER_NAMES}|g" \
    -e "s|__DOMAIN__|${DOMAIN}|g" \
    -e "s|__HSTS_HEADER__|${hsts}|g" \
    "$tpl" > "$tmp"
  mv "$tmp" "$ACTIVE"
}

if cert_present; then
  MODE="https"
  STAMP="$(cert_stamp)"
else
  MODE="http"
  STAMP=""
fi
render "$MODE"
echo "[napt-nginx] modo inicial: ${MODE} (${SERVER_NAMES})"

nginx -g 'daemon off;' &
NGINX_PID=$!

stop_nginx() {
  nginx -s quit 2>/dev/null || true
  wait "$NGINX_PID" 2>/dev/null || true
  exit 0
}
trap stop_nginx TERM INT

while kill -0 "$NGINX_PID" 2>/dev/null; do
  sleep 15
  if cert_present; then
    NEW_MODE="https"
    NEW_STAMP="$(cert_stamp)"
  else
    NEW_MODE="http"
    NEW_STAMP=""
  fi

  if [ "$NEW_MODE" != "$MODE" ] || { [ "$NEW_MODE" = "https" ] && [ "$NEW_STAMP" != "$STAMP" ]; }; then
    render "$NEW_MODE"
    if nginx -t >/dev/null 2>&1; then
      nginx -s reload
      MODE="$NEW_MODE"
      STAMP="$NEW_STAMP"
      echo "[napt-nginx] configuración actualizada a ${MODE} y recargada"
    else
      echo "[napt-nginx] nginx -t falló; se conserva la configuración anterior" >&2
      # Restaura la plantilla del modo activo para no dejar el archivo roto.
      if [ "$MODE" = "https" ]; then render https; else render http; fi
    fi
  fi
done

wait "$NGINX_PID"
