# Smoke baseline C-10 v3 — napt-progressive

**Capturado:** 2026-12-14T06:54:10Z a 2026-12-14T06:54:17Z UTC · **Sitio:** http://napt-progressive.localhost:8100

> Re-ejecución tras V-01/V-02/V-03/V-05/V-08/V-09/V-10/V-11/V-12/V-13. Comparado con `smoke-baseline-2.json`.

## Resumen

| Métrica | Valor |
|---|---:|
| Matriz (32 URLs) | 30 pass / 2 fail |
| Extras (4 URLs) | 4 pass / 0 fail |
| 5xx | 0 |
| URLs con cambios vs v2 | 5 |
| Regresiones | 0 |

## Fallos

| URL | Esperado | Status | Final | Detalle |
|---|---|---:|---:|---|
| `/sitemap.xml` | 200 | 301 | 404 | D-47: sitemaps deshabilitados por DISALLOW_INDEXING en dev/staging |
| `/wp-sitemap.xml` | 200 | 404 | 404 | D-47: sitemaps deshabilitados por DISALLOW_INDEXING en dev/staging |

## Checks de contenido (V-*)

- **V-02 About imágenes:** EN 4/4 y ES 4/4 → **pass** (DSCN2241, run-compressed, IMG_0981-1, IMG_0049-compressed)
- **V-03 Services categorías:** EN 4 (nutrition-coaching, other-services, personal-training, running) · ES 4 (coaching-de-running, consulta-de-nutricion, entrenamiento-personal, otros-servicios) → **pass**
- **V-01 Contacto ES form:** forms=1, ninja=26, labels=Nombre, Mensaje, Enviar → **pass**
- **V-12 Contacto iconos:** 3 → **pass**
- **V-13 Blog thumbnails:** EN IMG_1164=2, 20160206=2 · ES 0/0 → **pass**
- **V-08 Sidebar-primary:** producto EN ['MenuMy account', 'Cart', 'Terms and conditions'] · ES ['MenuMi cuenta', 'Carrito de compras', 'Términos y condiciones'] → **pass**
- **/es/caja/ con carrito:** no ejercitado (read-only); status 302 → http://napt-progressive.localhost:8100/es/carrito-de-compras/. Read-only: no se añadieron productos al carrito (evita escritura de sesión/BD).

## Cambios vs v2

| URL | Cambios |
|---|---|
| `/` | size_bytes: 55994 → 66490 |
| `/es/inicio/` | size_bytes: 56079 → 66675 |
| `/services/` | size_bytes: 51026 → 61176 |
| `/es/servicios/` | size_bytes: 50866 → 61216 |
| `/shop/` | size_bytes: 86520 → 54468 |

## Extras

| URL | Esperado | Status | Final | Resultado | Nota |
|---|---|---:|---:|---|---|
| `/videos/trxbosu/` | 404 | 404 | 404 | pass |  |
| `/sponsors_image/personal-training/` | 301 | 301 | 200 | pass | D-56: 301 a producto |
| `/product-category/running/` | 200 | 200 | 200 | pass |  |
| `/product-category/running-coaching/` | 404 | 404 | 404 | pass | D-68: 404 esperado tras cambio de slug a running |

## D-47 y D-68

- **D-47:** `/sitemap.xml` 301 → `http://napt-progressive.localhost:8100/wp-sitemap.xml` (final 404); `/wp-sitemap.xml` 404. **Sigue 404.**
- **D-68:** `/product-category/running/` 200; `/product-category/running-coaching/` 404 (deferred).

## Matriz completa

| URL | Status | Final | Tamaño | Título | Resultado |
|---|---:|---:|---:|---|---|
| `/` | 200 | 200 | 66490 | Nutrition and Personal Training | pass |
| `/es/` | 301 | 200 | 169 | 301 Moved Permanently | pass |
| `/es/inicio/` | 200 | 200 | 66675 | Nutrition and Personal Training | pass |
| `/about-us/` | 200 | 200 | 58102 | About us – Nutrition and Personal Training | pass |
| `/es/nosotros/` | 200 | 200 | 58183 | Acerca de nosotros – Nutrition and Personal T | pass |
| `/services/` | 200 | 200 | 61176 | Services – Nutrition and Personal Training | pass |
| `/es/servicios/` | 200 | 200 | 61216 | Servicios – Nutrition and Personal Training | pass |
| `/videos/` | 200 | 200 | 58238 | Videos – Nutrition and Personal Training | pass |
| `/es/videos-es/` | 200 | 200 | 58231 | Videos – Nutrition and Personal Training | pass |
| `/contact/` | 200 | 200 | 79694 | Contact – Nutrition and Personal Training | pass |
| `/es/contacto/` | 200 | 200 | 81340 | Contacto – Nutrition and Personal Training | pass |
| `/terms-and-conditions/` | 200 | 200 | 54803 | Terms and conditions – Nutrition and Personal | pass |
| `/es/terminos-y-condiciones/` | 200 | 200 | 54811 | Términos y condiciones – Nutrition and Person | pass |
| `/blog/` | 200 | 200 | 55989 | Blog – Nutrition and Personal Training | pass |
| `/es/blog-es/` | 200 | 200 | 54321 | Blog – Nutrition and Personal Training | pass |
| `/shop/` | 200 | 200 | 54468 | Shop – Nutrition and Personal Training | pass |
| `/cart/` | 200 | 200 | 118699 | Cart – Nutrition and Personal Training | pass |
| `/checkout/` | 302 | 200 | 0 |  | pass |
| `/my-account/` | 200 | 200 | 57153 | My account – Nutrition and Personal Training | pass |
| `/es/carrito-de-compras/` | 200 | 200 | 119700 | Carrito de compras – Nutrition and Personal T | pass |
| `/es/caja/` | 302 | 200 | 0 |  | pass |
| `/es/mi-cuenta/` | 200 | 200 | 57181 | Mi cuenta – Nutrition and Personal Training | pass |
| `/product/personal-training-one-on-one-10-sessions/` | 200 | 200 | 83403 | One on One – Nutrition and Personal Training | pass |
| `/es/product/una-persona/` | 200 | 200 | 81875 | Una persona – Nutrition and Personal Training | pass |
| `/wp/wp-login.php` | 200 | 200 | 7760 | Log In ‹ Nutrition and Personal Training — Wo | pass |
| `/wp-json/` | 200 | 200 | 1297600 |  | pass |
| `/sitemap.xml` | 301 | 404 | 0 |  | fail |
| `/wp-sitemap.xml` | 404 | 404 | 54245 | Page not found – Nutrition and Personal Train | fail |
| `/robots.txt` | 200 | 200 | 254 |  | pass |
| `/info.php` | 404 | 404 | 153 | 404 Not Found | pass |
| `/dev/` | 404 | 404 | 153 | 404 Not Found | pass |
| `/app/wp-login.php` | 301 | 200 | 169 | 301 Moved Permanently | pass |

JSON completo: `smoke-baseline-3.json`. Sin cambios en BD, tema, nginx, compose, A ni B.
