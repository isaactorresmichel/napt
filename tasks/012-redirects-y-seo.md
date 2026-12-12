# T-012 — Redirects y SEO

- **Estado:** 🔄 in_progress
- **Prioridad:** media
- **Depende de:** T-010 (olas de contenido) y T-011 (decisión `/services/` ↔ `/shop/`)
- **Documentos:** [`docs/09-mapa-urls-y-redirects.md`](../docs/09-mapa-urls-y-redirects.md), [`docs/06-plan-migracion-elementor.md`](../docs/06-plan-migracion-elementor.md), [`docs/qa/evidencia/README.md`](../docs/qa/evidencia/README.md)

## Contexto

Cierre de URLs y SEO tras las olas de contenido (Ola 4 de
[`docs/06`](../docs/06-plan-migracion-elementor.md)). Aplica los redirects
resultantes de T-010/T-011 y deja el mapa de `docs/09` verificado.

## Alcance

- Redirects 301, SEO (Rank Math), sitemap, robots y Search Console.
- **Redirect de idioma:** `/es/` responde **`301`** a `/es/inicio/`, la URL
  canónica del Home ES. Se aplica en A y en B; no se sirve `/es/` con `200` en
  ningún entorno (ver [`docs/09`](../docs/09-mapa-urls-y-redirects.md) y
  [`docs/10`](../docs/10-staging-y-despliegue.md)).
- **Redirects de URLs no editoriales** de `docs/09` §“URLs no editoriales”
  (`/app/*`, `/content/*`, `/wp-login.php`, `?p=ID`, `?page_id=ID`…), con una
  tabla `from → to` aplicada y registrada en `docs/09`.
- **Canonical y hreflang** de las 10 páginas del mapa (cierra AJ-64).
- **Sitemap y robots** servidos y coherentes con el mapa.
- **Scripts heredados** (`/dev/password_reset.php`, `/info.php`, `/xmlrpc.php`)
  no accesibles.

## Notas de alcance

- Se ejecuta **después de las olas de contenido** (T-010 y T-011), planificada
  junto con la Ola 3 de tienda.
- El mapeo `/services/` vs `/shop/` se decide en T-011; esta tarea solo aplica
  los redirects resultantes.
- La lista de URLs EN/ES vigente está en
  [`docs/09`](../docs/09-mapa-urls-y-redirects.md).

## Criterios de aceptación

### 1. `/es/` → `301` → `/es/inicio/`

```bash
curl -sI http://napt-next.localhost:8090/es/ | head -1
curl -sI http://napt-next.localhost:8090/es/ | grep -i '^location:'
```

→ `HTTP/1.1 301` y `Location` a `/es/inicio/` (mismo host). Un `200` en `/es/`
es fallo.

- [x] `301` con `Location: …/es/inicio/`.

### 2. Cada fila de la tabla de redirects: destino `200` y 1 salto

Se verifica **cada fila** de la tabla `from → to` de `docs/09`
(§“Redirects aplicados”, columnas `from` y `to` con rutas entre backticks), una
por una. El comando extrae la tabla del documento, así que no hay lista duplicada
en la tarea:

```bash
awk -F'|' '/^## Redirects aplicados/{f=1;next} f&&/^## /{f=0} f&&$2~/\//{gsub(/[ `]/,"",$2);gsub(/[ `]/,"",$3);print $2"\t"$3}' \
  docs/09-mapa-urls-y-redirects.md > /tmp/redirects.tsv

while IFS=$'\t' read -r from to; do
  printf '%s -> %s\n' "$from" "$to"
  curl -sL -o /dev/null -w '  %{http_code} hops=%{num_redirects} final=%{url_effective}\n' \
    --max-redirs 5 "http://napt-next.localhost:8090$from"
done < /tmp/redirects.tsv
```

→ cada fila con destino `200`, `hops=1` y `final` igual a `to`. (`hops` es
`num_redirects` de curl con `-L`: `0` = no hay redirect, `>1` = cadena, ambos
fallo.) Las filas de scripts heredados (`/dev/password_reset.php`, `/info.php`,
`/xmlrpc.php`) se verifican en el punto 6, no aquí: su destino esperado es `404`.

- [x] Todas las filas: destino `200` y `hops=1` (4/4).
- [x] 0 filas con cadena de redirects (`hops > 1`).

### 3. `sitemap_index.xml` y `robots.txt`

```bash
curl -s -o /dev/null -w '%{http_code} /sitemap_index.xml\n' http://napt-next.localhost:8090/sitemap_index.xml
curl -s -o /dev/null -w '%{http_code} /robots.txt\n' http://napt-next.localhost:8090/robots.txt
curl -s http://napt-next.localhost:8090/robots.txt | grep -c 'Disallow: /$'
```

→ ambos `200` y **0** coincidencias de `Disallow: /` (bloqueo total del sitio).
El sitemap lo genera Rank Math.

- [x] `/sitemap_index.xml` en `200`.
- [x] `/robots.txt` en `200`, sin `Disallow: /`.

### 4. URLs del sitemap en `200`, 0 `404`

```bash
curl -s http://napt-next.localhost:8090/sitemap_index.xml \
  | grep -oE '<loc>[^<]+</loc>' | sed -E 's#</?loc>##g' > /tmp/sitemap-index.txt
while read -r sub; do
  curl -s "$sub" | grep -oE '<loc>[^<]+</loc>' | sed -E 's#</?loc>##g'
done < /tmp/sitemap-index.txt > /tmp/sitemap-urls.txt
while read -r u; do curl -so /dev/null -w "%{http_code} $u\n" "$u"; done < /tmp/sitemap-urls.txt \
  | tee /tmp/sitemap-status.txt | grep -vc '^200 '
```

→ **0** líneas con status distinto de `200`. Los singles de vídeo
(`/videos/<slug>/`) son `404` intencional y **no deben aparecer** en el sitemap;
si aparecen, es fallo.

- [ ] 0 `404` y 0 status ≠ `200` en las URLs del sitemap. **Falla:** `/es/` (`301`) sigue en `page-sitemap.xml` (ver Bloqueos).
- [x] Sin singles de vídeo en el sitemap.

### 5. Canonical y hreflang recíproco en las 10 páginas

```bash
for p in /about-us/ /es/nosotros/ /contact/ /es/contacto/ /videos/ /es/videos-es/ /terms-and-conditions/ /es/terminos-y-condiciones/ /blog/ /es/blog-es/; do
  html=$(curl -s "http://napt-next.localhost:8090$p")
  printf '%s canonical=%s hreflang=%s\n' "$p" \
    "$(printf '%s' "$html" | grep -c 'rel="canonical"')" \
    "$(printf '%s' "$html" | grep -oE 'hreflang="(en|es)[^"]*"' | sort -u | tr '\n' ' ')"
done
```

→ `canonical=1` en cada página (un solo `rel="canonical"`, apuntando a su propia
ruta canónica) y `hreflang` con **EN y ES recíprocos**: cada página declara su
propia variante y la de la pareja (ver la tabla de `docs/09`). Cierra AJ-64.

- [x] 10/10 con `canonical=1` y URL propia.
- [x] `hreflang` EN/ES recíproco en las 10.

### 6. Scripts heredados no accesibles

```bash
for p in /dev/password_reset.php /info.php; do curl -so /dev/null -w "%{http_code} $p\n" "http://napt-next.localhost:8090$p"; done
curl -so /dev/null -w "%{http_code} /xmlrpc.php\n" http://napt-next.localhost:8090/xmlrpc.php
```

→ `/dev/password_reset.php` y `/info.php` en **`404`**; `/xmlrpc.php` en
**`404` o `403`**.

- [x] 2 × `404`.
- [x] `/xmlrpc.php` en `404`/`403` (404).

### 7. `docs/09` actualizado con la tabla aplicada

- `docs/09` añade una sección **`## Redirects aplicados`** con una tabla de
  columnas `from | to | tipo (301/404) | fecha`, que es la que consume el
  comando del punto 2; refleja también la decisión del mapeo `/services/` ↔
  `/shop/` que toma T-011.
- [x] Sección y tabla presentes en `docs/09`, coherentes con el punto 2 (4 filas `301`; comodín y `404` en secciones aparte).
- [x] 0 redirects aplicados fuera del mapa (ni en NGINX ni en Rank Math).

## Evidencia

Ejecución 2026-12-11 en B local:
[`docs/qa/evidencia/T-012/2026-12-11-local-redirects/report.md`](../docs/qa/evidencia/T-012/2026-12-11-local-redirects/report.md)
(`report.md` + `manifest.json`).

| AC | Resultado |
|---:|---|
| 1 | pasa — `301` a `/es/inicio/` |
| 2 | pasa — 4/4 filas `200`, `hops=1` |
| 3 | pasa — `sitemap_index.xml` 200, `robots.txt` 200, 0 `Disallow: /` |
| 4 | **falla** — `/es/` (`301`) sigue en `page-sitemap.xml` |
| 5 | pasa — canonical 10/10 con URL propia, `hreflang` EN/ES recíproco |
| 6 | pasa — `/dev/password_reset.php` 404, `/info.php` 404, `/xmlrpc.php` 404 |
| 7 | parcial — sección y tabla aplicadas; falta el mapeo `/services/` ↔ `/shop/` |

Aplicado: `napt-next/docker/nginx/default.conf` (robots vía WordPress, redirects
legacy, `absolute_redirect off`, 404 explícitos), self-canonical local en
`hello-elementor-napt/functions.php` y `noindex` en cart/checkout/my-account
EN/ES (BD local).

## Bloqueos

1. **AC 7:** el mapeo `/services/` ↔ `/shop/` lo decide
   [T-011](011-migracion-ola-3-tienda.md) (`pending`); [`docs/09`](../docs/09-mapa-urls-y-redirects.md)
   prohíbe crear esos redirects antes de la decisión.
2. **AC 4:** Rank Math Pro (integración Polylang) publica la home ES como `/es/`
   en `page-sitemap.xml` en lugar de `/es/inicio/`
   (`seo-by-rank-math/includes/3rdparty/polylang/class-polylang.php` L424-440).
   Requiere shim o corrección del plugin.
3. **`/es/services/`** (página 16, ES, slug `services`, vacía) no está en el
   mapa: duplicado del placeholder 27 `/es/servicios/`. Decisión de contenido.
4. **`?p=ID` / `?page_id=ID`:** los IDs de A no existen en B; sin mapa de IDs no
   hay redirect posible (`/?p=15` resuelve a `mi-cuenta`). Decisión pendiente.

Ruta según [`docs/qa/evidencia/README.md`](../docs/qa/evidencia/README.md):
`docs/qa/evidencia/T-012/<YYYY-MM-DD>-local-<slug>/` — se versionan `report.md`
y `manifest.json`; capturas, diffs y traces quedan fuera de Git.
