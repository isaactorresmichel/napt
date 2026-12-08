# Scripts

Utilidades del workspace. No modifican el legacy salvo la importación/sanitización de una copia local.

| Script | Uso | Notas |
|---|---|---|
| `db-import.sh` | `./scripts/db-import.sh legacy <dump.sql>` | Pide confirmación; verifica tablas |
| `db-export.sh` | `./scripts/db-export.sh legacy` | Genera dump con fecha y SHA-256 |
| `db-sanitize.sh` | `./scripts/db-sanitize.sh legacy https://staging...` | Reemplaza dominio y limpia datos básicos |
| `smoke-test.sh` | `./scripts/smoke-test.sh http://napt-legacy.localhost:8080` | Valida HTML, `<title>`, avisos, redirects EN/ES y admin |
| `visual-baseline.mjs` | `node scripts/visual-baseline.mjs <url> docs/visual-baseline` | Screenshots 4 breakpoints + `manifest.json`; controla estado de checkout/cuenta |

### `smoke-test.sh`

- `/` `200`, HTML ≥ 5 KiB (`MIN_BYTES`), `<title>` y sin avisos PHP.
- `/es/` `301` a `/es/inicio/` en A (en B, `/es/` se comprueba como `200`).
- `/es/inicio/` `200` con HTML válido.
- `/app/wp-admin/` `302` al login y `/app/wp-login.php` `200` (B usa `/wp/...`).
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
  - `account`: anónimo; sigue redirects y captura el destino final si da `200`.
  - `checkout`: añade el producto `137` al carrito y solo captura si la URL
    final contiene `/checkout/` con `200`. Si redirige al carrito u otra ruta,
    registra el redirect y no guarda la captura como checkout.
  - Si **no** se puede añadir el producto `137` al carrito, es un **fallo real**
    (`exit 1`), no una no-captura silenciosa.
- Verifica el status final (`200`) antes de capturar.
- Escribe `manifest.json` en el directorio de salida con: página, breakpoint,
  URL solicitada, URL final, status, `captured` (sí/no), `cause` y `reason`.
- Añade un `summary` para validar el baseline de A de un vistazo:
  `captured: 76`, `notCaptured: 16`, `failures: 0`,
  `notCapturedByForceSsl: 16` (92 entradas = 23 páginas × 4 breakpoints).
- **Ausencias aceptadas por force SSL:** en A `woocommerce_force_ssl_checkout=yes`
  hace que `/checkout/` y `/my-account/` (EN/ES) redirijan a `https://…:8080`,
  que A local no sirve (sin TLS). Son **16 no capturas documentadas y
  aprobadas**, no fallos; quedan con `cause: "force-ssl"` y su razón.
- Acumula fallos reales y termina con exit code 1, listando página y breakpoint.
  Las no capturadas por estado (incluido el `302` a HTTPS que A local no sirve)
  se listan como avisos y quedan en el manifiesto.

Validación del manifiesto:

```bash
jq '.summary' docs/visual-baseline/manifest.json
# captured 76 · notCaptured 16 · failures 0 · notCapturedByForceSsl 16
```

Requiere `npm install` y `npx playwright install chromium`.

## Requisitos

- Docker Desktop corriendo.
- `curl`, `shasum` (macOS).
- Los entornos A/B creados según los runbooks.

## Seguridad

- Los scripts que exportan o importan pueden manejar PII. No subir los dumps a git.
- `db-sanitize.sh` no garantiza anonimato total; revisar manualmente antes de compartir.
- No ejecutar `db-sanitize.sh` sobre la base original de A sin haber hecho un backup.

Hacer ejecutables:

```bash
chmod +x scripts/*.sh
```
