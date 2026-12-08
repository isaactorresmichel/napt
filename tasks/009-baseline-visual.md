# T-009 — Baseline visual 1:1 de A

- **Estado:** 🔄 en curso (decisiones del arquitecto aplicadas; captura pendiente de Playwright en el hilo de B)
- **Prioridad:** alta
- **Depende de:** T-004
- **Documentos:** [`docs/12-paridad-visual-1a1.md`](../docs/12-paridad-visual-1a1.md), [`docs/07-entorno-a-legacy.md`](../docs/07-entorno-a-legacy.md)

## Contexto

Antes de construir B hay que capturar el estado visual del legacy para comparar 1:1.

A ya está arriba e importado (93 tablas), y el HTML ya no lleva avisos PHP: el pool
de PHP-FPM fija `php_admin_flag[display_errors]=off`, `log_errors=on` y
`error_log=/proc/self/fd/2`. Sin eso, `/es/` y `/app/wp-admin/` devolvían `200` con
un body de avisos en lugar de `301`/`302`.

## Pasos

1. Con A corriendo e importado, capturar screenshots de:
   - Home EN/ES, About, Services, Videos, Contact, Terms, Blog.
   - Shop (solo EN), producto, carrito, checkout y mi cuenta.
   - **No capturar `shop-es`**: `/es/tienda/` es `404` en A.
2. Breakpoints: 1440, 1024, 768, 390.
3. Home ES canónica: **`/es/inicio/`** (`/es/` es `301`; no capturar el alias).
4. Checkout y cuenta con **estado controlado**:
   - Cuenta: contexto anónimo, destino final tras redirects.
   - Checkout: producto 137 en el carrito; capturar solo si el destino final es
     `/checkout/` con `200`; si redirige al carrito, registrar y no guardar.
5. Guardar en `docs/visual-baseline/` (o almacenamiento externo si pesa) y
   escribir `manifest.json` con página, breakpoint, URL solicitada, URL final,
   status, capturada sí/no y razón.
6. Documentar navegador, sistema y fecha.
7. Preparar script de comparación con Playwright/pixelmatch.

## Preparación ya hecha

- [x] `/es/` `301` → `/es/inicio/`; `/es/inicio/` `200` (27 KiB, con `<title>`, sin avisos).
- [x] `/app/wp-admin/` `302` al login; `/app/wp-login.php` `200`.
- [x] `scripts/smoke-test.sh` endurecido: tamaño mínimo, `<title>`, redirects de idioma/admin y detección de avisos. Pasa en verde contra A.
- [x] `scripts/visual-baseline.mjs`: `home-es` usa `/es/inicio/`, exige `200` por página y sale con `exit 1` si algo falla.
- [x] `shop-es` excluida del baseline: la página ES del Shop (ID 480) está en borrador y sin slug; `/es/tienda/` es `404`.
- [x] Control de estado en el script: cuenta anónima y checkout con producto 137; `manifest.json` con URL final, status, causa y razón.
- [x] Si no se puede añadir el producto 137 al carrito, es **fallo real** (`exit 1`), no no-captura silenciosa.
- [x] `manifest.json` con `summary` (`captured`, `notCaptured`, `failures`, `notCapturedByForceSsl`) para validar 76/16/0.
- [x] `node --check scripts/visual-baseline.mjs`, `bash -n scripts/smoke-test.sh` y smoke test en verde.
- [ ] Playwright instalado y baseline ejecutado (lo hace el hilo de B).

## Ejecución

```bash
# 1. A debe estar arriba y en verde
./scripts/smoke-test.sh http://napt-legacy.localhost:8080

# 2. Captura
npm install
npx playwright install chromium
node scripts/visual-baseline.mjs http://napt-legacy.localhost:8080 docs/visual-baseline
```

El script falla con exit code distinto de cero si alguna página no responde `200`
o si no puede añadir el producto 137 al carrito para preparar el checkout; un
baseline parcial por error real no se acepta. Las páginas no capturadas por
estado controlado (checkout redirigido, cuenta/checkout tras un `302` a HTTPS que
A local no sirve) quedan en `manifest.json` con su razón y se listan como avisos,
sin confundirse con fallos.

```bash
# Manifest generado
cat docs/visual-baseline/manifest.json | jq '.entries[] | select(.captured|not)'

# Validación del resumen (baseline aceptado de A: 76 capturadas, 16 no, 0 fallos)
jq '.summary' docs/visual-baseline/manifest.json
# {
#   "captured": 76,
#   "notCaptured": 16,
#   "failures": 0,
#   "notCapturedByForceSsl": 16
# }
```

Validación mínima esperada del manifiesto de A:

- `summary.captured === 76`
- `summary.notCaptured === 16`
- `summary.failures === 0`
- `summary.notCapturedByForceSsl === 16`
- `entries.length === 92`
- Ninguna entrada con `cause: "force-ssl"` tiene `captured: true`.

## Criterios de aceptación

- [ ] Capturas de las 23 páginas EN/ES del alcance aceptado (sin `shop-es`).
- [ ] 4 breakpoints por página (92 entradas: 76 capturadas).
- [ ] `manifest.json` con URL final, status, causa y razón por entrada, más `summary`.
- [ ] Las 16 no capturas por force SSL (checkout/cuenta EN/ES) documentadas y aceptadas.
- [ ] Navegador/entorno documentado.
- [ ] Script de comparación listo.
- [ ] Baseline accesible para el equipo.

## Evidencia

- 2026-12-08: `php-fpm -tt` confirma `clear_env = no`, `display_errors = 0`,
  `log_errors = 1`, `error_log = /proc/self/fd/2`; test de configuración OK.
- 2026-12-08: HTTP — `/` `200` 27 013 B; `/es/` `301` →
  `http://napt-legacy.localhost:8080/es/inicio/`; `/es/inicio/` `200` 27 185 B;
  `/app/wp-admin/` `302` → login; `/app/wp-login.php` `200` 3 366 B;
  `/wp-json/` `200`; `/feed/` `200`.
- 2026-12-08: avisos de LayerSlider (`create_function()` deprecated) visibles en
  `docker compose logs php-fpm`, ausentes del HTML.
- 2026-12-08: `./scripts/smoke-test.sh http://napt-legacy.localhost:8080` → OK
  (exit 0).
- 2026-12-08: `node --check scripts/visual-baseline.mjs` y
  `bash -n scripts/smoke-test.sh` → OK.
- 2026-12-08: `curl` — `/es/tienda/` `404`; `/shop/` `200`;
  `/checkout/` y `/my-account/` `302` → `https://…:8080` (sin TLS);
  `/?add-to-cart=137` `200` y `/cart/` `200`.
- 2026-12-08: productos canónicos con base WooCommerce: `/product/…` `200` y
  `/es/product/una-persona/` `200`; `/es/una-persona/` sin base da `404`.
- Capturas: pendientes.

## Hallazgos / bloqueos

- **`/es/tienda/` devuelve `404` en A.** La página ES del Shop (ID 480) está en
  **borrador** y con `post_name` vacío: no hay URL ES publicada.
  **Decisión (arquitecto):** excluir `shop-es` del baseline de A; `/es/tienda/`
  es el slug objetivo de B y se comparará contra `/shop/`. Ver
  [`docs/09`](../docs/09-mapa-urls-y-redirects.md) y
  [`docs/12`](../docs/12-paridad-visual-1a1.md).
- **Checkout y cuenta redirigen a HTTPS.** `woocommerce_force_ssl_checkout=yes`
  y `woocommerce_unforce_ssl_checkout=no` en A: `/checkout/` y `/my-account/`
  (EN y ES) responden `302` a `https://napt-legacy.localhost:8080/...`, pero
  NGINX local solo escucha en `80` (sin TLS), así que no hay destino `200` que
  capturar. El script lo registra como `captured: false` con `cause: "force-ssl"`
  y no navega a HTTPS.
  **Decisión (arquitecto, opción c): aceptar y documentar la ausencia.** Se
  aceptan **16 ausencias** (4 URLs × 4 breakpoints) como parte del baseline de A:
  76 capturadas + 16 no capturadas = 92 entradas. **No** se toca TLS ni la BD de
  A. Cualquier otra no captura (o no poder preparar el carrito) sigue siendo
  fallo con `exit 1`.
- El carrito con producto sí responde `200`; el checkout con carrito sigue
  redirigiendo a HTTPS (el redirect SSL ocurre antes que la lógica de carrito).
- **Base de permalinks de producto:** las URLs publicadas añaden `/product/`
  (`/es/product/` en ES). `/es/una-persona/` sin base da `404`, así que el
  baseline usa `/product/…` y `/es/product/una-persona/`. La tabla de
  [`docs/09`](../docs/09-mapa-urls-y-redirects.md) lista slugs, no URLs
  completas de producto: revisar antes de construir B (no cambia slugs).
