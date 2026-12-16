# Auditoría Polylang EN/ES y URLs — napt-progressive

**Fecha:** 2026-12-14 (UTC) · **Alcance:** solo lectura · **Sitio:** http://napt-progressive.localhost:8100
**Plugins:** Polylang Pro 3.9.2 + Polylang for WooCommerce 2.3 · `default_lang=en`, `hide_default=1`, `force_lang=1` (contenido en directorio).

## Resultado

| Contenido | EN | ES | Sistema/otros | Total |
|---|---:|---:|---:|---:|
| Páginas | 11 | 10 | 3 | 24 |
| Posts | 2 | 0 | 1 (`hello-world`) | 3 |
| Productos | 17 | 16 | 0 | 33 |

- **26 grupos de traducción** (10 páginas + 16 productos), todos con exactamente 2 elementos.
- **Producto legacy 256** (live 26, `group-nutrition-and-education-speaking`): solo EN, sin pareja ES. Correcto.
- **Página legacy 126/480:** live 5 (`shop`, legacy 126) existe y es EN; **la página 480 (ES) no existe** y `/es/tienda/` devuelve 404. El archivo ES de tienda sí responde en `/es/shop/` (200).
- Idiomas de contenido correctos: `<html lang="en-US">` en EN y `es-ES` en ES; parejas recíprocas y sin contenido inventado salvo `hello-world` (post por defecto de WP).

## URLs

| URL | Resultado |
|---|---|
| `/` (home EN) | 200 |
| `/es/inicio/` (home ES) | 200 |
| `/es/` | **301 → `/es/inicio/`** |
| Páginas ES de contenido | **7/7 → 200**: inicio, nosotros, servicios, videos-es, blog-es, contacto, terminos-y-condiciones |
| Productos ES | 16/16 → 200 |
| Páginas sistema ES | carrito 200, mi-cuenta 200; caja 302 → carrito (carrito vacío) |
| `/es/tienda/` | 404 (no existe página 480) |
| `/en/inicio/` | 301 → `/es/inicio/` (prefijo inválido corregido) |

No-200 esperados: `sample-page` 404 (sin idioma), `privacy-policy` y `refund_returns` 404 (draft), `hello-world` 404 (sin idioma), checkouts 302. Detalle por contenido en `polylang-urls-report.json`.

## Menús

- `primary_navigation` → **Main menu** (EN); `primary_navigation___es` → **Menu principal** (ES). Correcto.
- `social_navigation` y `social_navigation___es` → **Social Networks** (mismo menú en ambos idiomas). Correcto.
- `footer_navigation` **sin menú** (D-24). Correcto.
- Menús **Shop** y **Tienda** existen pero **sin location** (`locations: []`). Correcto.

**Hallazgos de idioma:**
1. **Home ES (`/es/inicio/`)** renderiza `<a href="/services" title="Services">Services</a>` desde `front-page.php:123-124` (href hardcodeado a EN, etiqueta sin traducir). Enlaza a la página EN en vez de `/es/servicios/`.
2. **Menu principal (ES), ítem “Servicios” → `/es/services/` → 301 → `/services/` (página EN).** Se repite en las 5 páginas ES con menú; mezcla de idiomas y pierde la página `/es/servicios/`.
3. **Tienda (ES), ítem “Cerrar sesión” → `/my-account/customer-logout`** (endpoint global de WooCommerce en EN). Impacto menor.

Fuera de estos enlaces, páginas y productos no presentan mezcla: `lang` correcto en HTML, títulos/slugs por idioma y parejas recíprocas.

## Notices de `pll_the_languages()`

- `header.php:37` llama `pll_the_languages()` con `show_wrapper => false`; con esos argumentos **no genera notices**.
- Verificado que en Polylang 3.9 **omitir `show_wrapper` sí emite** `_doing_it_wrong` (“does not output a wrapper by default”). La llamada actual del tema está protegida.
- `debug.log` no contiene entradas de Polylang (solo LayerSlider y Ninja Forms).

## Observaciones

- `/en/` redirige a `/es/product/en-linea-6-semanas/` por el *redirect guess* de WordPress para 404, no por Polylang; `/en/<ruta>` sí resuelve al idioma correcto. Sin impacto en navegación normal.
- El switcher en contenido sin pareja (`shop`, producto 26) cae a `/es/` (home), comportamiento estándar de Polylang.

## Evidencia

```text
wp pll language list                  -> en (25), es (28)
wp menu location list                 -> footer_navigation sin menú; primary_navigation + ___es
SQL post_translations                 -> 26 grupos, count=2 en todos
curl / y /es/inicio/                  -> 200 / 200; /es/ -> 301 /es/inicio/
curl 7 URLs ES de contenido           -> 200 (7/7)
curl /es/services/                    -> 301 /services/
curl /es/tienda/ -> 404 · /es/shop/ -> 200
curl /es/inicio/ | grep href=/services -> enlace EN en home ES
pll_the_languages(show_wrapper=false) -> 0 notices
```

Sin cambios en `napt-legacy` ni `napt-next`. Diferencias para Deferred: página ES 480/`/es/tienda/`, ítem “Servicios” del menú ES y post `hello-world`.
