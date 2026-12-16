# Smoke baseline C-10 — napt-progressive

**Capturado:** 2026-12-14T05:53:36Z a 2026-12-14T05:53:38Z (UTC) · **Sitio:** http://napt-progressive.localhost:8100

> Baseline con **plantillas C-05 en curso** (developer 3). No es validación final; es evidencia con timestamp.

## Resumen

| Métrica | Valor |
|---|---:|
| URLs probadas | 32 |
| Pass | 30 |
| Fail | 2 |
| 5xx | 0 |

## Fallos

| URL | Esperado | Status | Final | Detalle |
|---|---|---:|---:|---|
| `/sitemap.xml` | 200 | 301 | 404 | 301 a /wp-sitemap.xml que responde 404: sitemap no resuelve |
| `/wp-sitemap.xml` | 200 | 404 | - | sitemap core de WordPress no disponible (404) |

Los dos fallos son de **sitemap/SEO**, no atribuibles a plantillas C-05. El resto de rutas responde según lo esperado en este baseline.

## Resultados por URL

| URL | Status | CT | Tamaño | Título | Resultado |
|---|---:|---|---:|---|---|
| `/` | 200 | text/html | 54458 | Nutrition and Personal Training | pass |
| `/es/` | 301 | text/html | 169 | 301 Moved Permanently | pass |
| `/es/inicio/` | 200 | text/html | 54533 | Inicio – Nutrition and Personal Training | pass |
| `/about-us/` | 200 | text/html | 53895 | About us – Nutrition and Personal Training | pass |
| `/es/nosotros/` | 200 | text/html | 53881 | Acerca de nosotros – Nutrition and Personal Training | pass |
| `/services/` | 200 | text/html | 51026 | Services – Nutrition and Personal Training | pass |
| `/es/servicios/` | 200 | text/html | 50852 | Servicios – Nutrition and Personal Training | pass |
| `/videos/` | 200 | text/html | 50542 | Videos – Nutrition and Personal Training | pass |
| `/es/videos-es/` | 200 | text/html | 50940 | Videos – Nutrition and Personal Training | pass |
| `/contact/` | 200 | text/html | 75280 | Contact – Nutrition and Personal Training | pass |
| `/es/contacto/` | 200 | text/html | 76499 | Contacto – Nutrition and Personal Training | pass |
| `/terms-and-conditions/` | 200 | text/html | 51069 | Terms and conditions – Nutrition and Personal Training | pass |
| `/es/terminos-y-condiciones/` | 200 | text/html | 50982 | Términos y condiciones – Nutrition and Personal Training | pass |
| `/blog/` | 200 | text/html | 51787 | Blog – Nutrition and Personal Training | pass |
| `/es/blog-es/` | 200 | text/html | 50860 | Blog – Nutrition and Personal Training | pass |
| `/shop/` | 200 | text/html | 86513 | Shop – Nutrition and Personal Training | pass |
| `/cart/` | 200 | text/html | 114961 | Cart – Nutrition and Personal Training | pass |
| `/checkout/` | 302 | text/html | 0 |  | pass |
| `/my-account/` | 200 | text/html | 53419 | My account – Nutrition and Personal Training | pass |
| `/es/carrito-de-compras/` | 200 | text/html | 114807 | Carrito de compras – Nutrition and Personal Training | pass |
| `/es/caja/` | 302 | text/html | 0 |  | pass |
| `/es/mi-cuenta/` | 200 | text/html | 53319 | Mi cuenta – Nutrition and Personal Training | pass |
| `/product/personal-training-one-on-one-10-sessions/` | 200 | text/html | 77351 | One on One – Nutrition and Personal Training | pass |
| `/es/product/una-persona/` | 200 | text/html | 74687 | Una persona – Nutrition and Personal Training | pass |
| `/wp/wp-login.php` | 200 | text/html | 7206 | Log In ‹ Nutrition and Personal Training — WordPress | pass |
| `/wp-json/` | 200 | application/json | 1297576 |  | pass |
| `/sitemap.xml` | 301 | text/html | 0 |  | fail |
| `/wp-sitemap.xml` | 404 | text/html | 50504 | Page not found – Nutrition and Personal Training | fail |
| `/robots.txt` | 200 | text/plain | 254 |  | pass |
| `/info.php` | 404 | text/html | 16 |  | pass |
| `/dev/` | 404 | text/html | 50504 | Page not found – Nutrition and Personal Training | pass |
| `/app/wp-login.php` | 404 | text/html | 16 |  | pass |

## Notas de concurrencia

- Captura realizada entre 2026-12-14T05:53:36Z y 2026-12-14T05:53:38Z UTC (una sola pasada, 32 GET).
- Contenedores nginx y php-fpm reiniciados ~1 min antes de la captura; developer 3 trabaja en plantillas C-05.
- Sin respuestas 5xx durante la ventana; los 200/302 esperados se mantuvieron estables.
- Títulos y tamaños son una foto del estado actual: pueden cambiar al cerrar las plantillas.

## Seguridad (solo GET)

- `/info.php`: 404 (correcto)
- `/dev/`: 404 (correcto)
- `/app/wp-login.php`: 404 (correcto; sin exposición de wp-admin por /app)
- `/wp/wp-login.php`: 200 (login canónico de Bedrock; solo GET, sin credenciales)

JSON completo: `smoke-baseline.json`. Sin escrituras, formularios, pagos ni login.
