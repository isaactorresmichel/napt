# 09 — Mapa de URLs y redirects

## Regla general

**Conservar los slugs actuales** siempre que sea posible. Así se minimizan redirects y se preserva el SEO. Los cambios se limitan a:

- URLs internas del core (`/app/*`).
- Assets (`/content/*`).
- URLs que se decidan cambiar por claridad o por la nueva estructura de B.
- Productos descontinuados.

> **Productos:** se migran los 33 con sus slugs EN/ES. **Pedidos:** no se migran; el historial queda archivado en A.
>
> **Home ES:** la URL final es **`/es/inicio/`**. `/es/` responde **`301`** a
> `/es/inicio/` en A (mismo host) y la misma regla se fija para B:
> `/es/` → `301` → `/es/inicio/`. No se sirve `/es/` con `200` en ningún entorno.

---

## Mapa de páginas y productos

> **Slugs vs. rutas completas:** en las filas `page` la columna muestra la **ruta
> completa**; en las filas `product` muestra **solo el slug**. WooCommerce
> publica los productos bajo `/product/<slug>/` (`/es/product/<slug>/` en ES).
> No se cambian slugs: la base `/product/` se añade al construir B y es la que
> usa el baseline.

| ID EN | Tipo | Título EN | URL EN | ID ES | URL ES |
|---:|---|---|---|---:|---|
| 15 | page | Home | `/` | 453 | `/es/inicio/` |
| 18 | page | Blog | `/blog/` | 470 | `/es/blog-es/` |
| 28 | page | About us | `/about-us/` | 460 | `/es/nosotros/` |
| 30 | page | Services | `/services/` | 475 | `/es/servicios/` |
| 34 | page | Videos | `/videos/` | 468 | `/es/videos-es/` |
| 36 | page | Contact | `/contact/` | 466 | `/es/contacto/` |
| 126 | page | Shop | `/shop/` | 480 | `/es/tienda/` (objetivo de B; no publicada en A) |
| 127 | page | Cart | `/cart/` | 477 | `/es/carrito-de-compras/` |
| 128 | page | Checkout | `/checkout/` | 478 | `/es/caja/` |
| 129 | page | My account | `/my-account/` | 479 | `/es/mi-cuenta/` |
| 132 | page | Terms and conditions | `/terms-and-conditions/` | 473 | `/es/terminos-y-condiciones/` |
| 131 | product | One on One — 10 sessions | `/personal-training-one-on-one-10-sessions/` | 486 | `/es/una-persona/` |
| 134 | product | Group (max 2) — 10 sessions | `/personal-training-group-2-people-10-sessions/` | 487 | `/es/grupo-max-2-personas-10-sesiones/` |
| 135 | product | Group (max 2) — single session | `/personal-training-group-2-people-single-session/` | 488 | `/es/grupo-max-2-personas-sesion-unica/` |
| 137 | product | One on One — 1 session | `/personal-training-one-on-one-1-session/` | 489 | `/es/una-persona-1-sesion/` |
| 138 | product | In person — 1 race | `/running-inperson-1-race/` | 491 | `/es/en-persona-1-carrera/` |
| 139 | product | Online training — 6 weeks | `/personal-training-online-training-6-weeks/` | 490 | `/es/en-linea-6-semanas/` |
| 140 | product | Online — 1 race | `/online-1-race/` | 492 | `/es/enlinea-1-carrera/` |
| 142 | product | Basic nutrition coaching | `/basic-nutrition-coaching/` | 497 | `/es/consulta-basica-de-nutricion/` |
| 143 | product | Sports nutrition coaching | `/sports-nutrition-coaching/` | 498 | `/es/nutricion-deportiva/` |
| 177 | product | Online 8-week program | `/online-training-8-weeks/` | 495 | `/es/programa-enlinea-8-semanas/` |
| 248 | product | Monthly fee — more than 1 race | `/monthly-fee-for-more-than-1-race-program-all-online/` | 496 | `/es/programa-mensual-running/` |
| 249 | product | Monthly packages (3/6 months) | `/montly-packages-available-in-3-and-6-months-please-contact-me-first-for-availability/` | 499 | `/es/paquetes-mensuales-disponibles-en-3-y-6-meses/` |
| 250 | product | Simple consultation | `/simple-training-or-nutrition-consultation/` | 506 | `/es/consulta-simple-de-nutricion-sin-plan-alimenticio/` |
| 251 | product | Nutrition + training bundles | `/nutrition-personal-training-bundles/` | 503 | `/es/paquetes-de-nutricion-y-entrenamiento-personal/` |
| 254 | product | Corporate training | `/corporate-training/` | 502 | `/es/educacion-a-grupos-corporativo/` |
| 255 | product | Race nutrition support | `/race-nutrition-support/` | 501 | `/es/apoyo-nutricional-durante-la-competencia/` |

> **Shop ES (ID 480):** la página existe en A pero está en **borrador**
> (`draft`) y sin slug (`post_name` vacío). `/es/tienda/` responde **404** y
> `/?page_id=480` también. Por tanto `/es/tienda/` es el **destino propuesto en
> B**, no una URL publicada de A: no hay contenido ni redirect que conservar.
> El baseline de A no la captura (ver
> [`tasks/009`](../tasks/done/009-baseline-visual.md)).

> **Base de productos:** verificada en A. Sin esa base, `/es/una-persona/`
> responde `404`; la URL real es `/es/product/una-persona/` y es la que usa el
> baseline de A (ver [`tasks/009`](../tasks/done/009-baseline-visual.md)).

> **`/services/` ↔ `/shop/` (resuelto en Ola 3, 2026-12-12):** en A la opción
> `woocommerce_shop_page_id` apunta a la **página 30 “Services”**
> (`/services/`), que se renderiza como **archivo de categorías de producto** de
> WooCommerce (4 filas alternadas, badge PayPal y sidebar), no como landing con
> contenido propio. La página 126 “Shop” (`/shop/`) existe y responde `200`,
> pero con la plantilla de página y **sin contenido** (solo el H1). B replica el
> mapeo: `woocommerce_shop_page_id = 26` (Services, `/services/`), 27 es su
> traducción ES (`/es/servicios/`, `200`) y 6 (`/shop/`) queda como página
> separada `200` sin contenido. **No hay redirect entre `/services/` y
> `/shop/`.** `/es/tienda/` (equivalente de la 480 de A) es la página ES **158**
> “Tienda”, traducción de la **6**, y responde **`200`** con H1 `Tienda`
> (página separada vacía, como `/shop/`; no es la shop archive). Resuelto en
> [`tasks/011`](../tasks/done/011-migracion-ola-3-tienda.md) el 2026-12-12.
>
> **Verificación de cierre (P7.2, 2026-12-12):** el bucle de URLs comprueba
> **56 URLs únicas** del sitemap (`post` 5, `page` 15, `product` 35,
> `category` 2) con **0 status ≠ 200, 0 redirects y 0 cadenas**; las **34 rutas
> de producto** responden `200` sin hops; `/services/`, `/es/servicios/`,
> `/shop/` y `/es/tienda/` responden `200` con H1 propio (`Services`,
> `Servicios`, `Shop`, `Tienda`) y **ningún redirect entre ellas**. Los únicos
> `301` siguen siendo las 4 filas documentadas (`/es/`, `/sitemap.xml`,
> `/wp-login.php`, `/app/wp-login.php`), a 1 salto; `/es/services/` sigue `410`.
> Mapeo **cerrado**; evidencia en
> [`qa/evidencia/T-011/2026-12-12-b-plantillas`](qa/evidencia/T-011/2026-12-12-b-plantillas/report.md).
> Observación SEO menor: Rank Math incluye `/services/` en `page-sitemap.xml` y
> también en `product-sitemap.xml` (shop page); misma URL canónica, sin
> redirect.

> **Singles de vídeo (B) — 404 intencional.** El CPT `videos` no tiene single
> público en A, así que `/videos/<slug>/` y `/es/videos-es/<slug>/` responden
> **404 sin redirección** en B, por paridad. Se implementa con un filtro
> `redirect_canonical` acotado a rutas de un solo segmento bajo las bases de
> vídeo (`web/app/mu-plugins/napt-content-types.php`); no se desactiva el
> canonical global ni se cambian `public`, `publicly_queryable` ni `rewrite`.
> No afecta a `/videos/`, `/es/videos-es/` ni a `/online-training/` (post del
> Blog EN, `200`).

> **Override local de force SSL (solo BD local de A):** las rutas canónicas de
> este mapa **no cambian**. El snapshot de A trae
> `woocommerce_force_ssl_checkout=yes`, que redirige `/checkout/`,
> `/es/caja/`, `/my-account/` y `/es/mi-cuenta/` a `https://…:8080` (no servible
> en local). Para capturar el baseline se pone a `no` **solo en la BD local
> importada**; `woocommerce_unforce_ssl_checkout` queda en `no` y no se tocan
> `home` ni `siteurl`. Ver
> [`07-entorno-a-legacy.md`](07-entorno-a-legacy.md#override-local-de-force-ssl-solo-bd-local).

---

## URLs no editoriales

| Legacy | Destino propuesto | Acción |
|---|---|---|
| `/app/*` (core, wp-admin, wp-includes) | `/wp/*` (Bedrock) | Redirigir solo lo público; el admin cambia de ruta |
| `/app/wp-login.php` | `/wp/wp-login.php` | Avisar a la clienta del nuevo login |
| `/app/xmlrpc.php` | Deshabilitado | 403/404 |
| `/content/*` (plugins, themes, uploads) | `/app/*` (Bedrock) o `/media/*` | Redirigir assets y uploads antiguos |
| `/wp-login.php` (404 actual) | `/wp/wp-login.php` | 301 opcional |
| `/feed/` | `/feed/` | Mantener |
| `/sitemap.xml` | Generado por SEO plugin | Mantener |
| `/robots.txt` | Generar | Mantener |
| `?p=ID`, `?page_id=ID` | — | No soportado: IDs no migrados; sin redirect |
| Adjuntos `/?attachment_id=ID` | URL del archivo | 301 si se detecta |

---

## Redirects aplicados

Tabla de lo aplicado en B (local, 2026-12-11). Es la fuente que consume el
criterio 2 de [`tasks/012`](../tasks/done/012-redirects-y-seo.md): cada fila debe
responder `301` con **un salto** y destino `200`.

| from | to | tipo | fecha |
|---|---|---|---|
| `/es/` | `/es/inicio/` | 301 | 2026-12-11 |
| `/sitemap.xml` | `/sitemap_index.xml` | 301 | 2026-12-11 |
| `/wp-login.php` | `/wp/wp-login.php` | 301 | 2026-12-11 |
| `/app/wp-login.php` | `/wp/wp-login.php` | 301 | 2026-12-11 |

Mecanismo por fila:

- `/es/` → `/es/inicio/`: Polylang (front page estática por idioma). No se sirve
  `/es/` con `200` en ningún entorno.
- `/sitemap.xml` → `/sitemap_index.xml`: Rank Math (`class-router.php`).
- `/wp-login.php` y `/app/wp-login.php` → `/wp/wp-login.php`: NGINX
  (`docker/nginx/default.conf`), porque A servía el login bajo `/app/` y B
  (Bedrock) lo sirve bajo `/wp/`.

### No aplicado (bloqueado)

- **`?p=ID` y `?page_id=ID`:** **no soportado, sin redirect.** Los `ID` de A no
  existen en B (los posts se recrearon), así que un mapeo por ID apuntaría a
  contenido ajeno; p. ej. `/?p=15` en B resuelve a la página ES `mi-cuenta`.
  Decisión cerrada: no se crea redirect ni mapa de IDs. Documentado en
  [`tasks/012`](../tasks/done/012-redirects-y-seo.md) (AC 1/2 y evidencia).

---

## Reglas comodín (aplicadas, fuera de la tabla)

Se aplican en NGINX pero **no** se listan en `## Redirects aplicados` porque el
destino depende del path de origen y su verificación fila a fila no aplica:

| from | to | tipo | mecanismo |
|---|---|---|---|
| `/content/*` (wp-content de A) | `/app/*` (wp-content de B) | 301 | NGINX |
| `/app/wp-admin/*` (core de A) | `/wp/wp-admin/*` (core de B) | 301 | NGINX |

No hay redirect de assets con destino `200` hoy: los uploads migrados viven en
`/app/uploads/2026/12/` y los de A en `/content/uploads/2017/02/`, así que el
mapeo es de path y el archivo puede no existir.

---

## Scripts heredados bloqueados

| from | tipo | mecanismo |
|---|---|---|
| `/dev/password_reset.php` | 404 | NGINX (`location ^~ /dev/`) |
| `/info.php` | 404 | NGINX (`location = /info.php`) |
| `/xmlrpc.php` | 404 | NGINX (`location = /xmlrpc.php`) |
| `/app/xmlrpc.php` | 404 | NGINX (`location = /app/xmlrpc.php`) |

---

## URLs bloqueadas (410)

| from | tipo | motivo | mecanismo |
|---|---|---|---|
| `/es/services/` | 410 | Página ES duplicada (ID 16, movida a papelera el 2026-12-12) del placeholder `/es/servicios/` (ID 27). Sin esta regla, Polylang resuelve la URL por el slug EN y sirve `200` con el contenido ES. | NGINX (`location = /es/services/`) |

---

## Sitemap

`page-sitemap.xml` publica **`/es/inicio/`** y no `/es/`. La integración Polylang
de Rank Math devuelve la raíz del idioma para el home ES
(`seo-by-rank-math/includes/3rdparty/polylang/class-polylang.php`), así que B
corrige la URL con el mu-plugin `web/app/mu-plugins/napt-seo.php`:

- Filtro `rank_math/sitemap/xml_post_url`, prioridad 20 (después del de Polylang,
  prioridad 10): si el post es la traducción ES de `page_on_front`, devuelve
  `get_permalink()`.
- Guardas: no hace nada si Polylang no está activo (`function_exists('pll_get_post')`)
  y acepta el `stdClass` que Rank Math pasa como `$post`.
- **No** se parchea el plugin de Rank Math.
- La caché del sitemap vive en transients `_transient_sitemap_*_rank_math_*.xml`
  (modo `db`); tras cambiar URLs se purgan y se limpia WP Rocket.

---

## Estrategia de redirects


### 1. Cambios de dominio

Si el sitio nuevo conserva `https://nutritionandpersonaltraining.com`, no hay redirect de dominio. Si se lanza en un dominio temporal, definir `WP_HOME`/`WP_SITEURL` y redirigir el dominio final al lanzar.

### 2. `www`

Unificar en `https://nutritionandpersonaltraining.com` (sin `www`) con 301, y emitir certificado para ambos nombres.

### 3. Slugs

Mantener los slugs de la tabla. Para los que cambien, crear una tabla `from → to` y aplicarla en NGINX o en el plugin de redirecciones (Rank Math Redirections / Redirection).

### 4. Productos descontinuados

Redirigir a `/shop/` o `/services/` según el caso, con 301.

### 5. Idioma

Polylang con `hide_default`:

- EN: `/slug/`
- ES: `/es/slug/`
- Home ES: `/es/inicio/` (canónica); `/es/` → `301` a `/es/inicio/`.

Si se cambia el prefijo de ES, actualizar todos los enlaces internos y redirects.

---

## Ejemplo de NGINX

```nginx
# Core legacy
location ~ ^/app/(wp-admin|wp-login\.php) {
    return 301 /wp/$1;
}

# Assets legacy
location ~ ^/content/ {
    return 301 /app/$request_uri;
}

# Scripts peligrosos
location ~ ^/(dev|info\.php) {
    return 404;
}

location = /xmlrpc.php {
    return 404;
}
```

> Ajustar a la estructura final de B. En Bedrock, el core y los assets viven bajo `/wp/` y `/app/`.

---

## Verificación

- [ ] Crawl del sitio legacy para listar todas las URLs 200.
- [ ] Crawl del sitio nuevo para detectar 404.
- [ ] Probar cada redirect con `curl -I`.
- [ ] Search Console: enviar sitemap nuevo y revisar cobertura.
- [ ] Analítica: comparar tráfico y rebotes después del lanzamiento.
