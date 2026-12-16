# Auditoría C-09-03 / C-09-05 — slugs, redirects y SEO

**Fecha:** 2026-12-14 · **Modo:** solo lectura · **Sitio:** http://napt-progressive.localhost:8100
Sin cambios en tema, BD, HTML, nginx, compose, A ni B.

## C-09-03 — Slugs

| Grupo | Esperado | Coincide | Diferencias |
|---|---:|---:|---|
| Páginas | 21 | 21 | 0 |
| Posts | 2 | 2 | 0 |
| Productos | 33 | 33 | 0 |
| Menús | 5 (23 items) | 5 (23 items) | 0 |

- Comparado contra `content/manifest/{pages,products,menus}.json`; slugs, estado e idioma por `_napt_legacy_id`.
- URLs de página contra docs/09: **21/21**. Productos: **32/33** documentados; el **256** no está en docs/05 ni docs/09 (D-18), su slug vive en el manifest.
- Menús live: `social-networks` (20), `main-menu` (21), `shop` (22), `menu-principal` (23), `tienda` (24); conteos 3/6/4/6/4.

## C-09-03 — Redirects

| Ruta | Estado | Destino | Veredicto |
|---|---|---|---|
| `/es/` | 301 | `/es/inicio/` → 200 (1 salto) | OK |
| `/wp-login.php` | 301 | `/wp/wp-login.php` → 200 | OK |
| `/app/wp-login.php` | 301 | `/wp/wp-login.php` → 200 | OK |
| `/content/uploads/…` | 301 | `/app/uploads/…` → 200 | OK |
| `/content/plugins/…` | 301 | `/app/plugins/…` (destino puede no existir) | OK (regla de path) |
| `/app/wp-admin/` | 301 | `/wp/wp-admin/` → 302 login | OK |
| `/sitemap.xml` | 301 | `/wp-sitemap.xml` → **404** | Deferred (AUD-01 / D-47) |
| `/es/services/` | **200** | duplica `/es/servicios/` | Deferred (D-25 / AUD-02): docs/09 espera 410 |
| `/es/tienda/` | 404 | — | Deferred (AUD-03 / D-23): A no tenía URL publicada |
| `/product-category/running/` | 200 | — | OK (slug corregido en V-03) |
| `/product-category/running-coaching/` | 404 | — | Deferred (D-68): evaluar redirect si hay enlaces externos |

## C-09-05 — Rank Math / SEO

**Rank Math no está instalado** (ni free ni Pro); no hay opciones `rank_math_*`. Activos: Dynamic Featured Image, LayerSlider, napt-core, Ninja Forms, Polylang Pro/WC, WooCommerce, WooCommerce PayPal Payments. ZIP Pro 3.0.126 disponible en `plugins/`; requiere el free 1.0.284 (docs/anexos).

| Señal | Estado |
|---|---|
| `/sitemap.xml` | 301 → `/wp-sitemap.xml` (redirect de WP core) |
| `/wp-sitemap.xml` | **404** en dev: sitemap core deshabilitado por `blog_public` efectivo 0 (D-47); en producción debe dar 200 |
| `/sitemap_index.xml` | 404 (no hay plugin SEO) |
| `/robots.txt` | 200, generado por WooCommerce, **sin** línea `Sitemap:` |
| `<title>` | Presente (WP/GeneratePress), sin control por página |
| Meta description | Ausente |
| Canonical | Presente en home y singulares; **ausente en archivos** (`/services/`, `/es/servicios/`) y en `/es/services/` |
| hreflang | Presente (Polylang): en/es; en el archivo ES apunta a `/es/servicios/` |
| noindex | `noindex, nofollow` en todas las páginas por el mu-plugin de dev; `blog_public` en BD = 1 |
| OG/Twitter/schema | Ausentes |

**Qué falta para C-09-05:** plugin SEO instalado por build, sitemap gestionado con 200 en producción, meta descriptions/OG/schema, canonical en archivos y URLs duplicadas, directiva Sitemap en robots, noindex solo en staging y gestor de redirects para D-68.

## Hallazgos y Deferred

| ID | Severidad | Hallazgo | Deferred |
|---|---|---|---|
| SL-01 | info | 21/2/33 slugs y 5 menús coinciden con el manifest | — |
| SL-02 | baja | Producto 256 fuera de docs/09 (32/33) | D-18 |
| RD-01 | info | Redirects aplicados correctos en 1 salto | — |
| RD-02 | media | `/sitemap.xml` → `/wp-sitemap.xml` 404 en dev | AUD-01 / D-47 / C-09-06 |
| RD-03 | media-alta | `/es/services/` 200 duplica `/es/servicios/`, sin canonical | D-25 / AUD-02 |
| RD-04 | baja | `/es/tienda/` 404 (sin URL legacy) | AUD-03 / D-23 |
| RD-05 | baja | `running-coaching` 404 tras cambio de slug | D-68 |
| SEO-01 | alta | Rank Math ausente; C-09-05 no cerrable | C-09-05 (build) |
| SEO-02 | media | Sitemap core 404 por noindex; sin sitemap gestionado | C-09-05 / C-09-06 |
| SEO-03 | media | Sin descripciones/OG/schema; canonical ausente en archivos | C-09-05 |
| SEO-04 | baja | robots de Woo sin `Sitemap:`; noindex global de dev | C-09-06 / C-09-07 |

## Recomendación

- **C-09-03:** puede darse por cumplido en slugs (21/2/33/5) y redirects aplicados. Quedan D-25 (`/es/services/` 410), AUD-03 (`/es/tienda/`) y D-68 (`running-coaching`) como deferred.
- **C-09-05:** **deferred hasta build/producción**. Instalar Rank Math (free + Pro) en la imagen lo debe hacer developer 3, con decisión de licencia/fuente; no instalarlo en runtime (se pierde en rebuild y el noindex local impide validar el sitemap). Cerrar tras verificar: `/wp-sitemap.xml` 200 en prod, canonical en archivos, robots con Sitemap, noindex solo en staging y metadatos configurados.
- **C-09-06** queda bloqueado por C-09-05.

## Evidencia

```text
SQL post_name por _napt_legacy_id vs manifest        -> 21/21, 2/2, 33/33
SQL nav_menu terms + 23 nav_menu_item               -> 5/5 menus
curl -I /es/, /wp-login.php, /app/wp-login.php,
  /content/*, /app/wp-admin/                        -> 301 1 salto, destino 200/302
curl /sitemap.xml, /wp-sitemap.xml, robots.txt      -> 301, 404, 200
curl canonical/hreflang/meta robots                 -> canonical singulares, hreflang, noindex
wp plugin list + opciones rank_math                 -> sin Rank Math
```

**Límites:** no se instaló/activó Rank Math; no se cambió `blog_public`; el 200 del sitemap en producción se deduce de D-47 y no se validó en local.
