#!/usr/bin/env bash
#
# Smoke test para un entorno local (A legacy o Bedrock/C; B archivado).
#
# Valida algo más que el status: tamaño de HTML, <title>, avisos PHP en el
# cuerpo y redirects de idioma/admin. Falla si aparece HTML de avisos
# (Deprecated/Notice/Warning/Fatal error/Cannot modify header information).
#
# Uso:
#   ./scripts/smoke-test.sh http://napt-legacy.localhost:8080
#   ./scripts/smoke-test.sh http://napt-progressive.localhost:8100
#
# Variables opcionales:
#   MIN_BYTES   mínimo de HTML para páginas (default 5120 = 5 KiB)
#   TIMEOUT     timeout de curl en segundos (default 20)
#
set -uo pipefail

BASE="${1:-}"
if [[ -z "$BASE" ]]; then
  echo "Uso: $0 <base-url>" >&2
  exit 1
fi

BASE="${BASE%/}"
MIN_BYTES="${MIN_BYTES:-5120}"
TIMEOUT="${TIMEOUT:-20}"

# Modo: el legacy sirve el core bajo /app y escucha en 8080.
MODE="bedrock"
if [[ "$BASE" == *":8080"* ]]; then
  MODE="legacy"
fi
if [[ "$MODE" == "legacy" ]]; then
  ADMIN_PATH="/app/wp-admin/"
  LOGIN_PATH="/app/wp-login.php"
else
  ADMIN_PATH="/wp/wp-admin/"
  LOGIN_PATH="/wp/wp-login.php"
fi

# HTML de avisos PHP: variantes con y sin html_errors.
NOTICE_RE='(<b>(Deprecated|Notice|Warning|Fatal error)</b>|Cannot modify header information|(^|>)(Deprecated|Notice|Warning|Fatal error): )'

FAIL=0
WORK="$(mktemp -d)"
BODY_FILE="$WORK/body"
HEADER_FILE="$WORK/headers"
trap 'rm -rf "$WORK"' EXIT

ok()  { printf '  ✓ %-26s %s\n' "$1" "$2"; }
bad() { printf '  ✗ %-26s %s\n' "$1" "$2"; FAIL=1; }

# fetch <path>: escribe body/headers y deja "code size" en FETCH_CODE/FETCH_SIZE.
fetch() {
  local path="$1" meta
  meta="$(curl -s -o "$BODY_FILE" -D "$HEADER_FILE" \
    -w '%{http_code} %{size_download}' -m "$TIMEOUT" "$BASE$path" || echo "000 0")"
  FETCH_CODE="${meta%% *}"
  FETCH_SIZE="${meta##* }"
}

header_location() {
  # Portable: no depender de IGNORECASE (GNU awk) porque macOS usa BSD awk.
  tr -d '\r' < "$HEADER_FILE" | sed -n 's/^[Ll][Oo][Cc][Aa][Tt][Ii][Oo][Nn]:[[:space:]]*//p' | tail -1
}

# check_page <path> <expect> <label> [require_title] [min_bytes]
#   require_title: yes|no (default yes); min_bytes: 0 desactiva el mínimo.
check_page() {
  local path="$1" expect="$2" label="$3"
  local require_title="${4:-yes}" min_bytes="${5:-$MIN_BYTES}"

  fetch "$path"

  if [[ "$FETCH_CODE" != "$expect" ]]; then
    bad "$label" "HTTP $FETCH_CODE (esperado $expect)"
    return
  fi
  if (( FETCH_SIZE < min_bytes )); then
    bad "$label" "HTTP $FETCH_CODE pero ${FETCH_SIZE}B < ${min_bytes}B"
    return
  fi
  if [[ "$require_title" == "yes" ]] && ! grep -qi '<title>[^<]' "$BODY_FILE"; then
    bad "$label" "HTTP $FETCH_CODE ${FETCH_SIZE}B sin <title>"
    return
  fi
  if grep -qE "$NOTICE_RE" "$BODY_FILE"; then
    bad "$label" "avisos PHP en HTML: $(grep -oE "$NOTICE_RE" "$BODY_FILE" | head -1)"
    return
  fi
  ok "$label" "HTTP $FETCH_CODE ${FETCH_SIZE}B"
}

# check_redirect <path> <expect> <location-suffix> <label> [body]
#   body: empty|any (default empty). `empty` exige body 0 B (nginx `return 301`
#   emite ~169 B); `any` no compara tamaño y aplica NOTICE_RE al body para no
#   dejar pasar un 301 con avisos PHP.
check_redirect() {
  local path="$1" expect="$2" suffix="$3" label="$4" body="${5:-empty}"
  local location loc_base

  fetch "$path"
  location="$(header_location)"
  loc_base="${location%%\?*}"

  if [[ "$FETCH_CODE" != "$expect" ]]; then
    bad "$label" "HTTP $FETCH_CODE (esperado $expect)"
    return
  fi
  if [[ "$body" == "empty" ]]; then
    if [[ "$FETCH_SIZE" != "0" ]]; then
      bad "$label" "HTTP $FETCH_CODE con body de ${FETCH_SIZE}B (esperado 0)"
      return
    fi
  elif grep -qE "$NOTICE_RE" "$BODY_FILE"; then
    bad "$label" "avisos PHP en body: $(grep -oE "$NOTICE_RE" "$BODY_FILE" | head -1)"
    return
  fi
  if [[ "$loc_base" != *"$suffix" ]]; then
    bad "$label" "Location '$location' no termina en '$suffix'"
    return
  fi
  if [[ "$loc_base" == http* && "$loc_base" != "$BASE"* ]]; then
    bad "$label" "Location apunta fuera del entorno: $location"
    return
  fi
  ok "$label" "HTTP $FETCH_CODE → $location"
}

echo "Smoke test: $BASE  (modo: $MODE, min HTML: ${MIN_BYTES}B)"
echo

echo "· Páginas"
check_page "/" "200" "Home EN"
# Regla única en A y C: /es/ nunca sirve 200, redirige con 301 a /es/inicio/.
# body=any: el 301 de nginx (return) lleva HTML de ~169 B, no 0 B; en A lo
# produce PHP. Se valida status + Location y se descartan avisos PHP.
check_redirect "/es/" "301" "/es/inicio/" "Home ES (alias)" "any"
check_page "/es/inicio/" "200" "Home ES"

echo
echo "· Admin"
check_redirect "$ADMIN_PATH" "302" "wp-login.php" "Admin redirect"
check_page "$LOGIN_PATH" "200" "Login" "no" 0

echo
echo "· API y feeds"
# REST y feed no son HTML: no se exige <title> ni tamaño mínimo.
check_page "/wp-json/" "200" "REST API" "no" 0
check_page "/feed/" "200" "Feed RSS" "no" 0

echo
echo "· Opcionales"
printf '  · Shop:    %s\n' "$(curl -s -o /dev/null -w '%{http_code}' -m 10 "$BASE/shop/" || true)"
printf '  · ES shop: %s\n' "$(curl -s -o /dev/null -w '%{http_code}' -m 10 "$BASE/es/tienda/" || true)"

echo
if [[ "$FAIL" -eq 0 ]]; then
  echo "✓ Smoke test OK"
  exit 0
else
  echo "✗ Hay fallos; revisa logs del contenedor."
  exit 1
fi
