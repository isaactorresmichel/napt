# T-009 — Baseline visual 1:1 de A

- **Estado:** ✅ completado (baseline de A capturado y aceptado: 92 entradas, 92 capturadas, 0 no capturadas, 0 fallos; capturas fuera de Git)
- **Prioridad:** alta
- **Depende de:** T-004
- **Documentos:** [`docs/12-paridad-visual-1a1.md`](../../docs/12-paridad-visual-1a1.md), [`docs/07-entorno-a-legacy.md`](../../docs/07-entorno-a-legacy.md)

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
   - Cuenta: contexto anónimo; ruta final esperada `/my-account/` (EN) o
     `/es/mi-cuenta/` (ES).
   - Checkout: producto 137 en el carrito; ruta final esperada `/checkout/` (EN)
     o `/es/caja/` (ES); si redirige al carrito, a login u otra ruta, es fallo.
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
- [x] `manifest.json` con `summary` (`captured`, `notCaptured`, `failures`, `notCapturedByForceSsl`); esperado 92/0/0/0.
- [x] `node --check scripts/visual-baseline.mjs`, `bash -n scripts/smoke-test.sh` y smoke test en verde.
- [x] Playwright instalado y baseline ejecutado (captura completada el 2026-12-08).

## Ejecución

```bash
# 0. Override SOLO en la BD local importada (A local no sirve HTTPS)
cd napt-legacy
docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mysql -u root -p"$MYSQL_ROOT_PASSWORD" wordpress_napt \
  -e "UPDATE wp_options SET option_value='no' \
      WHERE option_name='woocommerce_force_ssl_checkout' AND option_value='yes'; \
      SELECT ROW_COUNT() AS changed;"
# changed = 1; woocommerce_unforce_ssl_checkout sigue en 'no'

# 1. A debe estar arriba y en verde
cd ..
./scripts/smoke-test.sh http://napt-legacy.localhost:8080

# 2. Captura a un directorio temporal vacío
npm install
npx playwright install chromium
OUT="$(mktemp -d "$TMPDIR/napt-baseline-a.XXXXXX")"
node scripts/visual-baseline.mjs http://napt-legacy.localhost:8080 "$OUT"
```

El script falla con exit code distinto de cero si **cualquier** entrada queda sin
capturar: error de red, status distinto de 200, redirect de checkout/cuenta fuera
de su ruta canónica, force SSL o carrito no preparable. Ese caso es fallo de
aceptación, no una no-captura silenciosa.

```bash
# Validación del manifiesto (92/92/0/0)
jq -e '(.entries|length)==92 and .summary.captured==92
       and .summary.notCaptured==0 and .summary.failures==0
       and .summary.notCapturedByForceSsl==0
       and all(.entries[]; .captured==true and .status==200)' "$OUT/manifest.json"

# 92 PNG
find "$OUT" -type f -name '*.png' | wc -l

# Solo si todo pasa: reemplazar juntos manifiesto y los 4 directorios canónicos
cp -R "$OUT"/1440 "$OUT"/1024 "$OUT"/768 "$OUT"/390 docs/visual-baseline/
cp "$OUT"/manifest.json docs/visual-baseline/manifest.json
```

Validación mínima esperada del manifiesto de A:

- `entries.length === 92`
- `summary.captured === 92`
- `summary.notCaptured === 0`
- `summary.failures === 0`
- `summary.notCapturedByForceSsl === 0`
- Todas las entradas con `captured: true` y `status: 200`

## Resultado del baseline

- **Fecha de captura:** 2026-12-08 (local) — `manifest.json.generatedAt` =
  `2026-12-08T19:45:50.358Z`.
- **Base:** `http://napt-legacy.localhost:8080` (A en `2f28bb2`; código y
  snapshot sin cambios; solo se cambió una opción en la **BD local**).
- **Total:** 92 entradas (23 páginas × 4 breakpoints) → **92 capturadas**,
  **0 no capturadas**, **0 fallos**, **0 force SSL**.
- **Verificación del manifiesto:** `entries.length = 92`,
  `summary = { captured: 92, notCaptured: 0, failures: 0, notCapturedByForceSsl: 0 }`.
- **Capturas por breakpoint:** 23 PNG en cada uno de 1440/1024/768/390
  (23 × 4 = 92).
- **Nota de orden del carrusel ES:** A ordena los slides de la home ES con
  `orderby=rand`, así que las capturas `home-es`/`home-en` de esta ejecución son
  **una muestra aleatoria** del orden. Sirven de referencia de layout y estilos,
  no de orden ni de slide activo; B fija el orden Entrenamiento personal →
  Coaching de running (excepción documentada).

### Entorno de captura

| Dato | Valor |
|---|---|
| Playwright | 1.65.2 |
| Navegador | Chromium 159.0.8154.6 (Chrome for Testing, revisión 1255), headless |
| Node.js | v24.19.0 |
| Sistema operativo | macOS 26.6.2 (build 25G83) |
| Arquitectura | arm64 (Apple Silicon) |
| Viewports | 1440×900, 1024×900, 768×1024, 390×844; `deviceScaleFactor: 1` |
| Modo de captura | `fullPage: true` tras 2 s de espera (sliders/animaciones) |
| BD local | `woocommerce_force_ssl_checkout=no`, `woocommerce_unforce_ssl_checkout=no` |

### Checkout y cuenta: override local y rutas esperadas

El snapshot de A trae `woocommerce_force_ssl_checkout=yes`: `/checkout/`,
`/es/caja/`, `/my-account/` y `/es/mi-cuenta/` respondían `302` a
`https://…:8080`, que A local no sirve. Para el baseline se puso a `no` **solo en
la BD local importada** (`changed = 1`; `unforce` sigue en `no`; `home`/`siteurl`
intactos). El código legacy y el snapshot de A no se tocaron.

Con el override, las cuatro rutas se capturan con estado controlado y el script
valida su ruta canónica:

| Página | Ruta solicitada | Ruta final esperada | Status |
|---|---|---|---|
| `checkout-en` | `/checkout/` | `/checkout/` | `200` |
| `checkout-es` | `/es/caja/` | `/es/caja/` | `200` |
| `account-en` | `/my-account/` | `/my-account/` | `200` |
| `account-es` | `/es/mi-cuenta/` | `/es/mi-cuenta/` | `200` |

Cualquier redirect a carrito, login, HTTPS u otra ruta, o cualquier status
distinto de `200`, es **fallo de aceptación** (`exit 1`). Si se reimporta el dump,
el flag vuelve a `yes`: repetir el override y el baseline.

## Ubicación de las capturas

- Archivos: `docs/visual-baseline/{1440,1024,768,390}/<pagina>.png` (92 PNG,
  `fullPage`; 23 por viewport).
- **No se versionan en Git:** contienen datos de contacto visibles. `.gitignore`
  excluye los cuatro directorios de viewport y deja versionado solo
  `docs/visual-baseline/manifest.json`.
- **Almacenamiento interno compartido pendiente de acordar** con el equipo y el
  cliente; hasta entonces las capturas viven solo en el entorno local del
  responsable de la captura. No se suben a Git, ni a servicios públicos, ni a B.

## Criterio de aceptación de la comparación A vs B

Se considera válida una comparación A vs B cuando:

1. **Misma matriz:** 23 páginas del alcance (sin `shop-es`) × 4 breakpoints
   (1440, 1024, 768, 390), con los mismos viewports y `fullPage`.
2. **Mismo estado controlado:** cuenta en contexto anónimo y checkout con el
   producto 137 en el carrito (o equivalente en B), siguiendo redirects y
   registrando URL final y status. En A, la ruta final debe ser la canónica
   (`/checkout/`, `/es/caja/`, `/my-account/`, `/es/mi-cuenta/`).
3. **Estados dinámicos deterministas:** slider ES con autoplay detenido y estado
   estable antes de capturar; orden estable de B “Entrenamiento personal” →
   “Coaching de running” en los 4 breakpoints (A usa `orderby=rand`, no se
   reproduce; excepción documentada), verificando por título con
   `slideToLoop(index, 0, false)` y esperando `realIndex`/`animating`; relacionados
   de WooCommerce comparados solo por presentación (A los muestra aleatorios) y
   formularios con placeholders EN `name/email/message`, ES
   `Nombre/E-mail/Mensaje` y sin labels visibles.
4. **Diff automático + revisión manual:** diff pixel a pixel (pixelmatch) y
   revisión lado a lado; sin diferencias visibles en layout, anchos, espaciados,
   tipografías, colores, imágenes, header/footer, menús, sliders (LayerSlider),
   formularios/estados y páginas WooCommerce.
5. **Tolerancia:** solo se aceptan diferencias inevitables de antialiasing o
   render de fuentes/subpíxeles, siempre documentadas. Una diferencia de
   estructura, tamaño, margen, color o elemento faltante es desviación: se
   corrige o se aprueba explícitamente.
6. **Registro:** cada desviación queda documentada con página, breakpoint, causa
   (markup, CSS, fuente, imagen, Elementor, Woo), ¿corregible?, decisión y
   aprobación, según [`docs/12`](../../docs/12-paridad-visual-1a1.md).
7. **Higiene:** las capturas de A y de B permanecen fuera de Git; solo se
   versionan los manifiestos y la documentación.

## Criterios de aceptación

- [x] Capturas de las 23 páginas EN/ES del alcance aceptado (sin `shop-es`).
- [x] 4 breakpoints por página (92 entradas: 92 capturadas, 0 no capturadas, 0 fallos).
- [x] `manifest.json` con URL final, status, causa y razón por entrada, más `summary`.
- [x] Checkout/cuenta EN/ES capturados en su ruta canónica con el override local de force SSL; `notCapturedByForceSsl = 0`.
- [x] Navegador/entorno documentado.
- [ ] Script de comparación listo (pendiente; T-009 solo captura el baseline).
- [x] Las capturas existen y el `manifest.json` está versionado; el acceso a las
      capturas por el equipo queda pendiente del almacenamiento interno compartido.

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
- 2026-12-08: override local — `UPDATE wp_options …` → `changed = 1`;
  `woocommerce_force_ssl_checkout=no`, `woocommerce_unforce_ssl_checkout=no`;
  `home`/`siteurl` sin cambios.
- 2026-12-08: `curl` — `/es/tienda/` `404`; `/shop/` `200`;
  `/checkout/` con producto `137` `200`; `/my-account/` `200`; `/es/caja/` `200`;
  `/es/mi-cuenta/` `200`.
- 2026-12-08: productos canónicos con base WooCommerce: `/product/…` `200` y
  `/es/product/una-persona/` `200`; `/es/una-persona/` sin base da `404`.
- 2026-12-08: baseline re-ejecutado a `$TMPDIR/napt-baseline-a.wOT54s` →
  `Resumen: 92 capturadas, 0 no capturadas (0 por force SSL), 0 fallos`;
  `jq -e` de aceptación → `true`; `92` PNG.
- 2026-12-08: QA del carrusel ES en A y producción, 4 viewports → 24 capturas en
  `/tmp/napt-qa-carousel/<viewport>/` + `results.json`: A cambia el orden entre
  viewports (efecto de `orderby=rand`), producción muestra siempre Entrenamiento
  personal → Coaching de running; sin diferencias de presentación entre slides con
  el mismo título.
- Capturas canónicas: `docs/visual-baseline/` con 23 PNG por viewport (92 total);
  manifiesto versionado.

## Hallazgos / bloqueos

- **`/es/tienda/` devuelve `404` en A.** La página ES del Shop (ID 480) está en
  **borrador** y con `post_name` vacío: no hay URL ES publicada.
  **Decisión (arquitecto):** excluir `shop-es` del baseline de A; `/es/tienda/`
  es el slug objetivo de B y se comparará contra `/shop/`. Ver
  [`docs/09`](../../docs/09-mapa-urls-y-redirects.md) y
  [`docs/12`](../../docs/12-paridad-visual-1a1.md).
- **Force SSL local resuelto.** El snapshot de A conserva
  `woocommerce_force_ssl_checkout=yes`; en la **BD local importada** se puso a
  `no` (autorizado por el arquitecto) para capturar checkout/cuenta por HTTP.
  `home`/`siteurl` no se tocaron y el snapshot de A sigue en `2f28bb2`.
  El script ya no acepta no-capturas: cualquier redirect fuera de la ruta
  canónica es fallo (`exit 1`).
- **Slider ES (Swiper) con orden aleatorio en A:** A ordena los slides con
  `orderby=rand` (`template-frontpage.php` → `ServicesFrontSlider.php`), así que
  el orden cambia en cada carga y no es responsive. **Excepción aprobada:** B usa
  orden estable “Entrenamiento personal” → “Coaching de running” en todos los
  viewports y **no** reproduce la aleatoriedad; la comparación se hace por título
  e índice (`slideToLoop(index, 0, false)`, esperando `realIndex` y
  `animating = false`). Consecuencia: **las capturas de home de este baseline son
  una muestra del orden aleatorio de A** y no valen como oráculo de orden (sí
  como referencia de layout/estilos). Ver
  [`docs/qa/qa-a-vs-produccion-2026-12-08.md`](../../docs/qa/qa-a-vs-produccion-2026-12-08.md)
  y [`docs/12`](../../docs/12-paridad-visual-1a1.md).
- **Productos relacionados aleatorios:** no bloquean la captura; la comparación
  se hace solo por **presentación** (columnas, tamaños, tipografía, botones,
  espaciados), no por conjunto ni orden.
- **Base de permalinks de producto:** las URLs publicadas añaden `/product/`
  (`/es/product/` en ES). `/es/una-persona/` sin base da `404`, así que el
  baseline usa `/product/…` y `/es/product/una-persona/`. La tabla de
  [`docs/09`](../../docs/09-mapa-urls-y-redirects.md) lista slugs, no URLs
  completas de producto: revisar antes de construir B (no cambia slugs).
