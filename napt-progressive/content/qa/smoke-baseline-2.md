# Smoke baseline C-10 v2 — napt-progressive

**Capturado:** 2026-12-14T06:07:33Z a 2026-12-14T06:07:40Z UTC · **Sitio:** http://napt-progressive.localhost:8100

> Re-ejecución tras CPT `videos`/`sponsors_image` y redirects. Comparado contra `smoke-baseline.json`.

## Resumen

| Métrica | Valor |
|---|---:|
| Matriz (32 URLs) | 30 pass / 2 fail |
| Extras (4 checks) | 4 pass / 0 fail |
| 5xx | 0 |
| URLs con cambios vs baseline 1 | 4 |

## Fallos

| URL | Esperado | Status | Final | Detalle |
|---|---|---:|---:|---|
| `/sitemap.xml` | 200 | 301 | 404 | D-47: 301 a /wp-sitemap.xml, que responde 404 (sitemaps deshabilitado en dev/staging) |
| `/wp-sitemap.xml` | 200 | 404 | 404 | D-47: sitemap deshabilitado por DISALLOW_INDEXING (no-index dev/staging) |

## Cambios vs baseline 1

| URL | Cambios |
|---|---|
| `/es/inicio/` | title: Inicio – Nutrition and Personal Training -> Nutrition and Personal Training |
| `/info.php` | title: — -> 404 Not Found |
| `/dev/` | title: Page not found – Nutrition and Personal Training -> 404 Not Found; size_bytes: 50504 -> 153 |
| `/app/wp-login.php` | status: 404 -> 301; redirect: — -> http://napt-progressive.localhost:8100/wp/wp-login.php; title: — -> 301 Moved Permanently |

## Extras

| URL | Esperado | Status | Final | Resultado | Nota |
|---|---|---:|---:|---|---|
| `/videos/` | 200 | 200 | 200 | pass |  |
| `/es/videos-es/` | 200 | 200 | 200 | pass |  |
| `/videos/trxbosu/` | 404 | 404 | 404 | pass |  |
| `/sponsors_image/personal-training/` | 301 | 301 | 200 | pass | D-56: 301 a producto; comportamiento documentado y diferido |

## Sitemap (D-47)

- `/sitemap.xml`: **301** → `http://napt-progressive.localhost:8100/wp-sitemap.xml` (final 404).
- `/wp-sitemap.xml`: **404**.
- **Sigue 404 por D-47** (sitemaps deshabilitados vía `DISALLOW_INDEXING` en dev/staging). Sin cambio.

## Matriz completa

| URL | Status | Final | Tamaño | Título | Resultado |
|---|---:|---:|---:|---|---|
| `/` | 200 | 200 | 55994 | Nutrition and Personal Training | pass |
| `/es/` | 301 | 200 | 169 | 301 Moved Permanently | pass |
| `/es/inicio/` | 200 | 200 | 56079 | Nutrition and Personal Training | pass |
| `/about-us/` | 200 | 200 | 53895 | About us – Nutrition and Personal Training | pass |
| `/es/nosotros/` | 200 | 200 | 53895 | Acerca de nosotros – Nutrition and Personal T | pass |
| `/services/` | 200 | 200 | 51026 | Services – Nutrition and Personal Training | pass |
| `/es/servicios/` | 200 | 200 | 50866 | Servicios – Nutrition and Personal Training | pass |
| `/videos/` | 200 | 200 | 54504 | Videos – Nutrition and Personal Training | pass |
| `/es/videos-es/` | 200 | 200 | 54394 | Videos – Nutrition and Personal Training | pass |
| `/contact/` | 200 | 200 | 75280 | Contact – Nutrition and Personal Training | pass |
| `/es/contacto/` | 200 | 200 | 76513 | Contacto – Nutrition and Personal Training | pass |
| `/terms-and-conditions/` | 200 | 200 | 51069 | Terms and conditions – Nutrition and Personal | pass |
| `/es/terminos-y-condiciones/` | 200 | 200 | 50996 | Términos y condiciones – Nutrition and Person | pass |
| `/blog/` | 200 | 200 | 51787 | Blog – Nutrition and Personal Training | pass |
| `/es/blog-es/` | 200 | 200 | 50540 | Blog – Nutrition and Personal Training | pass |
| `/shop/` | 200 | 200 | 86520 | Shop – Nutrition and Personal Training | pass |
| `/cart/` | 200 | 200 | 114961 | Cart – Nutrition and Personal Training | pass |
| `/checkout/` | 302 | 200 | 0 |  | pass |
| `/my-account/` | 200 | 200 | 53419 | My account – Nutrition and Personal Training | pass |
| `/es/carrito-de-compras/` | 200 | 200 | 114821 | Carrito de compras – Nutrition and Personal T | pass |
| `/es/caja/` | 302 | 200 | 0 |  | pass |
| `/es/mi-cuenta/` | 200 | 200 | 53333 | Mi cuenta – Nutrition and Personal Training | pass |
| `/product/personal-training-one-on-one-10-sessions/` | 200 | 200 | 77263 | One on One – Nutrition and Personal Training | pass |
| `/es/product/una-persona/` | 200 | 200 | 75399 | Una persona – Nutrition and Personal Training | pass |
| `/wp/wp-login.php` | 200 | 200 | 7206 | Log In ‹ Nutrition and Personal Training — Wo | pass |
| `/wp-json/` | 200 | 200 | 1297576 |  | pass |
| `/sitemap.xml` | 301 | 404 | 0 |  | fail |
| `/wp-sitemap.xml` | 404 | 404 | 50511 | Page not found – Nutrition and Personal Train | fail |
| `/robots.txt` | 200 | 200 | 254 |  | pass |
| `/info.php` | 404 | 404 | 153 | 404 Not Found | pass |
| `/dev/` | 404 | 404 | 153 | 404 Not Found | pass |
| `/app/wp-login.php` | 301 | 200 | 169 | 301 Moved Permanently | pass |

JSON completo: `smoke-baseline-2.json`. Sin cambios en BD, tema, nginx, compose, A ni B.
