# T-012 — Redirects y SEO: evidencia local

- **Tarea:** [`tasks/012-redirects-y-seo.md`](../../../../../tasks/done/012-redirects-y-seo.md)
- **Entorno:** B local (`http://napt-next.localhost:8090`), imágenes rebuild el 2026-12-11
- **A:** solo lectura (`http://napt-legacy.localhost:8080`), sin cambios
- **Veredicto:** **bloqueado** — 5/7 criterios pasan; AC 4 y AC 7 no se cumplen

## Resultado por criterio

| AC | Qué verifica | Resultado | Detalle |
|---:|---|---|---|
| 1 | `/es/` → `301` → `/es/inicio/` | **pasa** | `HTTP/1.1 301`, `Location: http://napt-next.localhost:8090/es/inicio/` |
| 2 | Cada fila de `docs/09` §Redirects aplicados: `200`, `hops=1` | **pasa** | 4/4 filas: `200 hops=1`, `final` = `to`; 0 cadenas |
| 3 | `sitemap_index.xml` y `robots.txt` en `200`, sin `Disallow: /` | **pasa** | `200` / `200`; `grep -c 'Disallow: /$'` = `0` |
| 4 | URLs del sitemap en `200`, 0 `404`, sin singles de vídeo | **falla** | 56 URLs, **1** con status ≠ `200`: `/es/` (`301`) |
| 5 | Canonical único y `hreflang` EN/ES recíproco en 10 páginas | **pasa** | `canonical=1` 10/10 con URL propia; pares `en`/`es` recíprocos |
| 6 | Scripts heredados inaccesibles | **pasa** | `/dev/password_reset.php` 404, `/info.php` 404, `/xmlrpc.php` 404 |
| 7 | `docs/09` con la tabla aplicada; 0 redirects fuera del mapa | **parcial** | Sección y tabla presentes; falta el mapeo `/services/` ↔ `/shop/` (lo decide T-011, pendiente) y el sitemap aún publica `/es/` |

## Comandos (extracto)

```bash
curl -sI http://napt-next.localhost:8090/es/ | head -1
# HTTP/1.1 301 Moved Permanently
curl -sI http://napt-next.localhost:8090/es/ | grep -i '^location:'
# Location: http://napt-next.localhost:8090/es/inicio/

awk -F'|' '/^## Redirects aplicados/{f=1;next} f&&/^## /{f=0} f&&$2~/\//{gsub(/[ `]/,"",$2);gsub(/[ `]/,"",$3);print $2"\t"$3}' \
  docs/09-mapa-urls-y-redirects.md | while IFS=$'\t' read -r from to; do
  curl -sL -o /dev/null -w "%{http_code} hops=%{num_redirects} final=%{url_effective}\n" --max-redirs 5 "http://napt-next.localhost:8090$from"
done
# 200 hops=1 final=.../es/inicio/
# 200 hops=1 final=.../sitemap_index.xml
# 200 hops=1 final=.../wp/wp-login.php
# 200 hops=1 final=.../wp/wp-login.php

curl -s -o /dev/null -w '%{http_code} /sitemap_index.xml\n' ...   # 200
curl -s -o /dev/null -w '%{http_code} /robots.txt\n' ...          # 200
curl -s .../robots.txt | grep -c 'Disallow: /$'                    # 0

# sitemap: 56 URLs únicas, 1 con status != 200
301 http://napt-next.localhost:8090/es/
# singles de vídeo en sitemap: 0

for p in /about-us/ /es/nosotros/ ... /blog/ /es/blog-es/; do ... done
# canonical=1 en 10/10, href = URL propia

for p in /dev/password_reset.php /info.php; do ...; done
# 404 /dev/password_reset.php · 404 /info.php · 404 /xmlrpc.php
```

## Inventario de A (solo lectura) y su estado en B

| Ruta | A | B | Nota |
|---|---|---|---|
| `/`, `/es/inicio/`, `/blog/`, `/es/blog-es/`, `/about-us/`, `/es/nosotros/`, `/services/`, `/es/servicios/`, `/videos/`, `/es/videos-es/`, `/contact/`, `/es/contacto/`, `/shop/`, `/cart/`, `/es/carrito-de-compras/`, `/checkout/`, `/es/caja/`, `/my-account/`, `/es/mi-cuenta/`, `/terms-and-conditions/`, `/es/terminos-y-condiciones/`, `/feed/` | 200 (checkout 302 por force SSL local) | 200 | Conservan slug; sin redirect |
| `/es/tienda/` | 404 (borrador sin slug) | 404 | Destino de B, no URL de A |
| `/sitemap.xml` | 404 | 301 → `/sitemap_index.xml` | Rank Math |
| `/app/wp-login.php` | 200 | 301 → `/wp/wp-login.php` | NGINX |
| `/content/uploads/2017/02/run-compressed.jpg` | 200 | 301 → `/app/uploads/2017/02/…` | Regla comodín (destino 404 hoy) |
| `/app/xmlrpc.php` | 405 | 404 | NGINX |
| `/dev/password_reset.php`, `/info.php` | 404 | 404 | NGINX explícito |

## Cambios aplicados

1. `napt-next/docker/nginx/default.conf`
   - `robots.txt`: `try_files $uri /index.php?$args;` (antes 404: NGINX buscaba un archivo inexistente).
   - `absolute_redirect off;` para que los `Location` conserven host y puerto (`:8090`).
   - Redirects 301: `/wp-login.php` y `/app/wp-login.php` → `/wp/wp-login.php`; `/app/wp-admin/*` → `/wp/wp-admin/*`; `/content/*` → `/app/*`.
   - `404` explícito: `/xmlrpc.php`, `/app/xmlrpc.php`, `/info.php`, `/dev/*`.
2. `napt-next/web/app/themes/hello-elementor-napt/functions.php`
   - El self-canonical local de QA cubría solo la home (`!is_front_page()`); ahora cubre todas las vistas con URL propia (singulares, front page y blog).
3. BD local de B
   - `noindex` (Rank Math) en `cart`, `checkout`, `my-account` EN/ES (IDs 7, 8, 9, 13, 14, 15) para sacar del sitemap URLs transaccionales (`/checkout/` responde 302 con carrito vacío).
4. `docs/09-mapa-urls-y-redirects.md`: nueva sección `## Redirects aplicados` (tabla `from | to | tipo | fecha`), reglas comodín y tabla de scripts 404.

No se tocó A, ni se activaron Search Console ni analítica.

## Desviaciones y hallazgos

- **Local es noindex por configuración:** `config/environments/development.php` define `DISALLOW_INDEXING=true`, que fuerza `blog_public=0` (WordPress core). No se cambia: es decisión de entorno. Por eso el canonical local lo emite el tema; en producción (indexable) lo emite Rank Math y el bloque del tema no se ejecuta.
- **`/es/` en el sitemap (AC 4):** Rank Math Pro, integración Polylang, `set_front_page_sitemap_url()` (`seo-by-rank-math/includes/3rdparty/polylang/class-polylang.php` L424-440) reescribe la home ES a la URL de idioma `/es/` en lugar del permalink `/es/inicio/`. No es configuración del proyecto: requiere shim (filtro `rank_math/sitemap/url`) o corrección aguas arriba.
- **`/es/services/` en el sitemap:** página ID 16 (`Services`, idioma `es`, slug `services`, contenido vacío) no mapeada en `docs/09`. Duplicado del placeholder ES `/es/servicios/` (ID 27). No rompe AC 4 (responde `200`) pero es incoherente con el mapa; decisión de contenido pendiente (¿papelera?).
- **`?p=ID` / `?page_id=ID`:** sin redirect. Los IDs de B no corresponden a los de A (`/?p=15` resuelve a la página ES `mi-cuenta`), así que un mapeo por ID apuntaría a contenido ajeno. Pendiente de decisión.

## Bloqueos

1. **AC 7 — mapeo `/services/` ↔ `/shop/`:** lo decide T-011, que sigue `pending`; `docs/09` prohíbe crear redirects entre ambas antes de esa decisión. Sin esa decisión la tabla aplicada no puede reflejarla.
2. **AC 4 — `/es/` publicado en `page-sitemap.xml`** por la integración Rank Math Pro + Polylang (ver hallazgo). Opciones: shim en mu-plugin/tema o esperar corrección del plugin.
3. **Dependencia T-010 (`pending`):** las olas de contenido no están cerradas; esta verificación cubre solo las URLs ya publicadas.

## Reproducir

```bash
cd napt-next && make build && make up && make rocket-init
# y los comandos de tasks/012-redirects-y-seo.md §Criterios de aceptación
```
