# Scripts

Utilidades del workspace. No modifican el legacy salvo la importación/sanitización de una copia local.

| Script | Uso | Notas |
|---|---|---|
| `env-a-up.sh` | `./scripts/env-a-up.sh [--no-build\|--rebuild\|--down\|--url]` | Levanta A (build + up), espera ≤120 s y reporta HTTP; `--down` conserva la BD |
| `env-b-up.sh` (archivado) | `archived/scripts/env-b-up.sh ...` | B archivado/retirado 2026-12-16 (ADR-009); conservado en `archived/scripts/` (fuera de git), no operativo |
| `env-progressive.sh` | `./scripts/env-progressive.sh <up [--build]\|down\|status\|smoke\|url\|help>` | Plan C (proyecto principal): `up` sin build por defecto; `down` sin `-v`; `status` solo lectura (HTTP, servicios y binds); `smoke` delega en `smoke-test.sh`; nunca toca A |
| `db-import.sh` | `./scripts/db-import.sh legacy <dump.sql>` · `./scripts/db-import.sh next <dump.sql>` | Pide confirmación; verifica tablas; usa `mariadb` si no hay `mysql`; `next` (B archivado) apunta a `archived/napt-next` |
| `db-export.sh` | `./scripts/db-export.sh legacy` · `./scripts/db-export.sh next` | Genera dump con fecha y SHA-256; usa `mariadb-dump` si no hay `mysqldump`; `next` (B archivado) apunta a `archived/napt-next` |
| `db-sanitize.sh` | `./scripts/db-sanitize.sh legacy https://staging...` | Reemplaza dominio y limpia datos básicos; en `next` (B archivado), WP-CLI corre como `www-data` |
| `smoke-test.sh` | `./scripts/smoke-test.sh http://napt-legacy.localhost:8080` | Valida HTML, `<title>`, avisos, redirects EN/ES y admin |
| `visual-baseline.mjs` | `node scripts/visual-baseline.mjs <url> docs/visual-baseline` | Screenshots 4 breakpoints + `manifest.json`; controla estado de checkout/cuenta |
| `text-parity.mjs` | `node scripts/text-parity.mjs` | C-10-02: diff textual A↔C de 96 vistas por secciones (`header`/`main`/`footer`); emite `content/qa/text-parity/{report.md,manifest.json}` |
| `visual-parity.mjs` | `node scripts/visual-parity.mjs [--classify-only]` | C-10-03: captura A y C de 96 vistas y compara con pixelmatch+pngjs; emite `content/qa/visual-third-pass/{manifest.json,deviations.md}` y capturas |

> Los scripts de B `visual-qa-woo.mjs` (QA 1:1 T-011) y `wp-migrate-woo-catalog.php`
> (migración Woo A→B) quedaron archivados en `archived/scripts/` (fuera de git);
> no los usa C.

### `smoke-test.sh`

- `/` `200`, HTML ≥ 5 KiB (`MIN_BYTES`), `<title>` y sin avisos PHP.
- `/es/` `301` a `/es/inicio/` en A y en B (regla única; nunca `200`).
- `/es/inicio/` `200` con HTML válido.
- `/app/wp-admin/` `302` al login y `/app/wp-login.php` `200` (Bedrock/C usa `/wp/...`).
- `/wp-json/` y `/feed/` `200` sin exigir `<title>`.
- Falla (exit 1) si el HTML contiene `Deprecated`, `Notice`, `Warning`,
  `Fatal error` o `Cannot modify header information`.
- Detecta el modo legacy por el puerto `8080`; cualquier otra base se trata como
  Bedrock.

### `visual-baseline.mjs`

- `home-es` usa `/es/inicio/` (home ES canónica; `/es/` es alias `301`).
- Excluye `shop-es`: `/es/tienda/` es `404` en A (la página ES del Shop está en
  borrador y sin slug). Queda registrada en `manifest.json` como excluida.
- **Estado controlado** con contexto aislado por página:
  - `account`: anónimo; exige que la URL final sea su **ruta canónica**
    (`/my-account/` EN, `/es/mi-cuenta/` ES) con `200`.
  - `checkout`: añade el producto `137` al carrito y exige que la URL final sea
    su **ruta canónica** (`/checkout/` EN, `/es/caja/` ES) con `200`.
  - Si **no** se puede añadir el producto `137` al carrito, es un **fallo real**
    (`exit 1`), no una no-captura silenciosa.
- Verifica el status final (`200`) antes de capturar.
- Escribe `manifest.json` en el directorio de salida con: página, breakpoint,
  URL solicitada, URL final, status, `captured` (sí/no), `cause` y `reason`.
- **Toda entrada no capturada es fallo de aceptación** (force SSL, redirect a
  carrito/login, error de red o status distinto de 200). El script termina con
  `exit 1` y lista página, breakpoint, causa y razón.
- `summary` esperado para A con el override local de force SSL:
  `captured: 92`, `notCaptured: 0`, `failures: 0`, `notCapturedByForceSsl: 0`
  (92 entradas = 23 páginas × 4 breakpoints).
- `notCapturedByForceSsl` cuenta **todas** las entradas con `cause: "force-ssl"`,
  estén capturadas o no.
- **Force SSL en A:** el snapshot trae `woocommerce_force_ssl_checkout=yes`, que
  redirige checkout/cuenta a `https://…:8080` (no servible en local). Antes de
  capturar, aplica el override **solo en la BD local** descrito en
  [`docs/07-entorno-a-legacy.md`](../docs/07-entorno-a-legacy.md#override-local-de-force-ssl-solo-bd-local).

Validación del manifiesto:

```bash
jq -e '(.entries|length)==92 and .summary.captured==92
       and .summary.notCaptured==0 and .summary.failures==0
       and .summary.notCapturedByForceSsl==0
       and all(.entries[]; .captured==true and .status==200)' \
  docs/visual-baseline/manifest.json
```

Las capturas (`1440/`, `1024/`, `768/`, `390/`) no se versionan; solo el
manifiesto.

Requiere `npm install` y `npx playwright install chromium`.

### `text-parity.mjs`

- C-10-02: compara el texto renderizado de **96 vistas** (23 páginas A↔C × 4
  viewports + 4 de `/es/tienda/`, AUD-03).
- Extrae `innerText` por secciones (`header#main-header`, `main.main`,
  `footer#main-footer`), quita zonas volátiles (selector de idioma, cookies,
  barra de admin, `.screen-reader-text`, inputs ocultos) y descarta líneas con
  nonces, hashes hexadecimales y horas.
- Normaliza entidades, comillas tipográficas, guiones, elipsis, NBSP y espacios;
  los saltos son fronteras de bloque, nunca wrapping de layout.
- Salida: `napt-progressive/content/qa/text-parity/report.md` y `manifest.json`
  con la matriz por página/viewport, el diff concreto por sección y la
  clasificación (`esperada`, `esperada + defecto`, `revisar`, `no comparable`).
- `NAPT_A_BASE` / `NAPT_C_BASE` sobrescriben las URLs. El carrito usa el producto
  `137` en A y `13` en C.

### `visual-parity.mjs`

- C-10-03: captura **A y C** de las mismas 96 vistas y compara cada par con
  `pixelmatch` 7 + `pngjs` 7.
- Capturas `fullPage` (deviceScaleFactor 1, 2000 ms tras `load`, animaciones
  desactivadas) en `content/qa/visual-third-pass/{a,c}/{viewport}/{page}.png`;
  los diffs van a `diff/{viewport}/{page}.png`.
- Mide `header#main-header`, `main.main`, `footer#main-footer` y `h1` (x, top,
  width, height) en ambos sitios y calcula deltas (tolerancia 5 px de docs/12).
- El diff de píxeles se hace sobre la región de contenido (`main`) para aislar
  el footer global; la gravedad combina ratio, delta de alto de `main` y
  overflow horizontal.
- Salida: `manifest.json` + `deviations.md` con la tabla de desviaciones,
  gravedad y causa. `--classify-only` recalcula sin volver a capturar.
- `NAPT_ONLY` / `NAPT_VIEWPORT` limitan páginas o viewports (depuración).
- Requiere `pixelmatch` y `pngjs` como devDependencies (ya en `package.json`).

## Requisitos

- Docker Desktop corriendo.
- `curl`, `shasum` (macOS).
- Los entornos A y C creados según los runbooks (B archivado).

## Seguridad

- Los scripts que exportan o importan pueden manejar PII. No subir los dumps a git.
- Los dumps de B archivado están en `archived/napt-next/db/dumps/` (ignorado por
  git; el respaldo verificado vive fuera del repo en
  `$HOME/Desktop/napt-archive/backups/napt-next/`); los de A a
  `napt-legacy/db/dumps/`, también ignorado.
- `db-sanitize.sh` no garantiza anonimato total; revisar manualmente antes de compartir.
- No ejecutar `db-sanitize.sh` sobre la base original de A sin haber hecho un backup.

Hacer ejecutables:

```bash
chmod +x scripts/*.sh
```
