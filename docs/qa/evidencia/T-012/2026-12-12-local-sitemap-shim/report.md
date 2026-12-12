# T-012 — Redirects y SEO (verificación de cierre)

- **Fecha:** 2026-12-12
- **Entorno:** local (`http://napt-next.localhost:8090`)
- **Alcance de esta ejecución:** shim del sitemap (`/es/inicio/`), limpieza de la
  página 16 (`/es/services/`), reformulación del AC 7 y verificación completa 1–7.
- **Veredicto:** ✅ pasa (7/7).

## Cambios aplicados en esta ejecución

| Archivo | Cambio |
|---|---|
| `napt-next/web/app/mu-plugins/napt-seo.php` | Nuevo mu-plugin. Filtro `rank_math/sitemap/xml_post_url` prioridad 20: si el post es la traducción ES de `page_on_front`, devuelve `get_permalink()`. Guardas `function_exists('pll_get_post')` y `stdClass`. |
| `napt-next/docker/nginx/default.conf` | `location = /es/services/` → `410` (duplicado EN-trasladado de `/es/servicios/`). |
| `docs/09-mapa-urls-y-redirects.md` | Fila `?p=` → no soportado; sección `## Sitemap`; sección `## URLs bloqueadas (410)`. |

## Etapa 2 — Página 16

Comprobaciones previas (2026-12-12):

1. `pll_get_post(26, 'es')` devolvía **16**, no 27 → se reasignó la traducción:
   `pll_save_post_translations(['en'=>26,'es'=>27])` y `['es'=>16]` aislado.
   Verificado: `pll_get_post(26,'es')=27`; `tr26={"en":26,"es":27}`;
   `tr27={"es":27,"en":26}`; `tr16={"es":16}`.
2. `wp menu item list main-menu-es` → la entrada «Servicios» apunta a **27**
   (`db_id` 42); la 16 no estaba en el menú ES. El menú EN apunta a **26**.
3. `wp post delete 16` → papelera (`post_status=trash`, slug
   `services__trashed`). Sin `--force`.

Resultado:

| URL | Antes | Después |
|---|---|---|
| `/es/services/` | 200 (duplicado de «Servicios») | **410** |
| `/es/servicios/` | 200 | 200 |
| `page-sitemap.xml` | incluía `/es/services/` y `/es/` | incluye `/es/inicio/`, sin `/es/` ni `/es/services/` |

## Comandos y resultados

### AC 1 — `/es/` → 301 → `/es/inicio/`

```text
HTTP/1.1 301 Moved Permanently
Location: http://napt-next.localhost:8090/es/inicio/
```

### AC 2 — Filas de `docs/09` §Redirects aplicados (4/4)

```text
/es/ -> /es/inicio/                 200 hops=1 final=/es/inicio/
/sitemap.xml -> /sitemap_index.xml  200 hops=1 final=/sitemap_index.xml
/wp-login.php -> /wp/wp-login.php   200 hops=1 final=/wp/wp-login.php
/app/wp-login.php -> /wp/wp-login.php 200 hops=1 final=/wp/wp-login.php
```

0 filas con `hops > 1`.

### AC 3 — `sitemap_index.xml` y `robots.txt`

```text
200 /sitemap_index.xml
200 /robots.txt
0 coincidencias de "Disallow: /"
```

### AC 4 — URLs del sitemap

```text
URLs únicas: 55
status ≠ 200: 0
singles de vídeo en el sitemap: 0
page-sitemap.xml: 1 × /es/inicio/ ; 0 × /es/
```

Las 56 URLs de la ejecución previa pasan a 55: se elimina `/es/services/`
(página 16 en papelera) y `/es/` se sustituye por `/es/inicio/` (sin cambio de
número). La caché del sitemap vive en transients
`_transient_sitemap_*_rank_math_*.xml` (modo `db`); se purgó y se limpió WP
Rocket antes de verificar.

### AC 5 — Canonical y hreflang (10/10)

```text
10/10 páginas con canonical=1 y hreflang recíproco en/en-CA/es/es-MX
```

### AC 6 — Scripts heredados

```text
404 /dev/password_reset.php
404 /info.php
404 /xmlrpc.php
```

### AC 7 — Mapa vs. aplicado

- Tabla de `docs/09` = 4 filas; las 4 verificadas en AC 2.
- 0 redirects fuera del mapa: los `301` de NGINX son las 4 filas + 2 comodines
  documentados (`/content/*`, `/app/wp-admin/*`); Rank Math no tiene tabla de
  redirecciones. El `410` de `/es/services/` está en §URLs bloqueadas.
- §No aplicado delega `/services/` ↔ `/shop/` a T-011; el AC no exige esa fila.

### Smoke test

```text
./scripts/smoke-test.sh http://napt-next.localhost:8090  →  exit 0 (✓ Smoke test OK)
```

## Desviaciones

- `/es/services/` no puede quedar en `404` por sí sola: Polylang resuelve la URL
  por el slug EN de la página 26 y sirve el contenido de la 27 con `200`
  (auto-translate). Se bloquea con `410` en NGINX, documentado en `docs/09`.
- El sitemap tiene 55 URLs, no 56: la página 16 ya no se publica.

## Riesgos / pendientes

- `/services/` ↔ `/shop/` sigue delegado a T-011 (sin redirect).
- `?p=ID` / `?page_id=ID`: no soportado, sin redirect (decisión 2026-12-12).
