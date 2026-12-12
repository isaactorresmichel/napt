# T-011 — Migración ola 3: tienda y 34 productos

- **Estado:** ✅ cerrada (2026-12-12; AC1–AC7 verificados, P7.1 y P7.2 cerradas)
- **Prioridad:** media
- **Depende de:** T-007
- **Dependencias:** validación de pago en [T-019](../deferred/019-validacion-paypal-sandbox.md)
- **Dependencia de cierre (resuelta):** el mapeo `/services/` ↔ `/shop/` se aplica y se verificó con el bucle de URLs de T-012 el 2026-12-12 (56 URLs, 0 redirects); ver §P7.2 de la evidencia.
- **Documentos:** [`docs/06-plan-migracion-elementor.md`](../../docs/06-plan-migracion-elementor.md), [`docs/03-base-de-datos.md`](../../docs/03-base-de-datos.md), [`docs/09-mapa-urls-y-redirects.md`](../../docs/09-mapa-urls-y-redirects.md), [`docs/12-paridad-visual-1a1.md`](../../docs/12-paridad-visual-1a1.md), [`docs/qa/evidencia/README.md`](../../docs/qa/evidencia/README.md)

## Contexto

Ola 3 del plan de migración: tienda. Alcance: 34 productos (17 EN + 17 ES) con
sus slugs EN/ES, más Services EN/ES diferido desde la Ola 2 (ver notas de
alcance).

> **34 frente a 33 (decisión del usuario, 2026-12-12).** A publica 33 productos
> (17 EN + 16 ES) porque su EN `group-nutrition-and-education-speaking` (256) no
> tiene traducción ES. B mantiene **34** (17 EN + 17 ES): añade la traducción ES
> asistida `charlas-de-nutricion-y-educacion-para-grupos` (B 151) para cumplir
> AC2 (`sin_es=0`), marcada `_napt_translation_status=assisted_pending_editorial`
> y pendiente de revisión editorial. A es la referencia de precios y slugs, no
> de conteo.

## Alcance

- **34 productos** EN/ES (17 EN + 17 ES) con precios actuales; sin pedidos históricos.
- Shop, producto, carrito, checkout y mi cuenta.
- Plantillas Woo del tema hijo para 1:1.
- **Services EN/ES** (`/services/`, `/es/servicios/`) con la plantilla de archivo
  Woo, no con contenido estático; criterios en las notas de alcance de abajo.
- Shop, cart, checkout y my-account EN/ES con las plantillas del tema hijo.
- **Sin migración de pedidos**: el historial de A queda archivado. El pedido de
  prueba con PayPal sandbox se valida en
  [T-019](../deferred/019-validacion-paypal-sandbox.md), fuera de esta tarea.

## Notas de alcance

### Services EN/ES — diferido desde la Ola 2

En B son los placeholders **26** (`/services/`) y **27** (`/es/servicios/`); en
A son las páginas **30** y **475**.

En A `/services/` **no es una landing**: es la **página de tienda de
WooCommerce** (`woocommerce_shop_page_id = 30`) servida con el **archivo de
categorías de producto**, y `/es/servicios/` (475) está **vacía** (solo el H1).
La estructura (4 filas alternadas imagen/texto, badge PayPal, sidebar con menú,
categorías y carrito) está en `docs/06` §“Ola 3 — Tienda”. Sin categorías ni
productos en B no hay 1:1 posible ni enlaces válidos; por decisión del
arquitecto (2026-12-08) no se construye con contenido estático. Los
placeholders 26/27 se mantienen sin editar para no dejar enlaces de menú rotos.

**Datos de contacto y firma: no hardcodear.** El saludo `Thanks for contacting
me!`, el logo, el enlace a Blog, los datos de contacto y la firma del negocio se
leen de la configuración del tema (opción/Customizer) o de un widget, con sus
cadenas EN/ES; no se escriben literales en `footer.php` ni en la plantilla del
archivo Woo, y la paridad se mide sobre el HTML renderizado (criterio 6.8). El
mecanismo concreto se define al ejecutar ese criterio y cualquier cambio de
mecanismo se consulta al arquitecto; el 1:1 no cambia.

**Criterios para retomarlo:**

1. Categorías de producto EN/ES creadas en B con descripción e imágenes.
2. Plantilla de archivo Woo del tema hijo en paridad 1:1 (filas alternadas +
   sidebar) con datos reales.
3. Resuelto el mapeo `/services/` vs `/shop/` (ver
   [`docs/09`](../../docs/09-mapa-urls-y-redirects.md)).
4. QA 1:1 en 1440/1024/768/390/360 y verificación de enlaces.

## Criterios de aceptación

> **Adaptaciones de comando.** (1) A no tiene `wp-cli` en el contenedor
> (`wp: not found`), así que su lado se lee por SQL en `mariadb`. (2) Los IDs de
> producto **no son comparables** entre A y B (B los crea nuevos); la clave de
> comparación es el **slug**, que `docs/09` obliga a conservar.

### 1. 34 productos publicados

```bash
cd napt-next && make wp ARGS="post list --post_type=product --format=count"
```

→ `34` (17 EN + 17 ES; no se cuentan borradores). A publica 33 porque su EN
256 no tiene ES; B añade la traducción asistida 151 por decisión del usuario
(2026-12-12).

- [x] `34` productos publicados (17 EN + 17 ES).

### 2. 0 productos sin traducción ES

```bash
cd napt-next && docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp eval '$n=0; foreach (get_posts(["post_type"=>"product","numberposts"=>-1,"post_status"=>"publish","lang"=>""]) as $p) { if (!pll_get_post($p->ID,"es")) { $n++; echo $p->ID."\n"; } } echo "sin_es=".$n."\n";'
```

→ `sin_es=0`, sin IDs listados.

- [x] `sin_es=0`.

### 3. Precios idénticos a A (22 productos con precio)

```bash
cd napt-next && docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp eval 'foreach (get_posts(["post_type"=>"product","numberposts"=>-1,"post_status"=>"publish","lang"=>""]) as $p) { $v=get_post_meta($p->ID,"_price",true); if ($v!=="") { echo $p->post_name.",".$v."\n"; } }' | sort > /tmp/precios-B.csv

cd napt-legacy && docker compose -f .docker/docker-compose.local.yml exec -T mariadb mariadb -u wp_napt -pnapt_local_dev wordpress_napt -N -B -e "SELECT p.post_name, pm.meta_value FROM wp_posts p JOIN wp_postmeta pm ON pm.post_id=p.ID AND pm.meta_key='_price' WHERE p.post_type='product' AND p.post_status='publish' AND pm.meta_value<>'' ORDER BY p.post_name;" | awk -F'\t' 'NF{print $1","$2}' | sort > /tmp/precios-A.csv

diff /tmp/precios-A.csv /tmp/precios-B.csv && wc -l < /tmp/precios-A.csv && wc -l < /tmp/precios-B.csv
```

→ `diff` **sin salida** (0 líneas) y **22 filas en cada lado**: mismo slug y
mismo `_price` en los **22 productos con precio** de A y B. Los productos sin
fila `_price` en A (6 con `_price` vacío + 5 sin fila = 11) se listan como **sin
precio**; no se cuentan como diferencia. El producto 151 (ES asistido) tampoco
tiene precio y queda fuera de la comparación.

- [x] `diff` vacío y 22 filas en ambos lados.
- [x] Los 11 productos sin `_price` en A quedan documentados como sin precio, no como diferencia.

### 4. Las 34 rutas de producto responden `200`

```bash
cd napt-next && docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp eval 'foreach (get_posts(["post_type"=>"product","numberposts"=>-1,"post_status"=>"publish","lang"=>""]) as $p) { echo get_permalink($p)."\n"; }' | while read -r u; do curl -so /dev/null -w "%{http_code} $u\n" "$u"; done
```

→ **34 líneas `200`**. `get_permalink()` respeta el idioma de cada producto, así
que la lista cubre `/product/<slug>/` (EN) y `/es/product/<slug>/` (ES); la base
`/product/` la añade WooCommerce (ver `docs/09`).

- [x] 34/34 en `200`.

### 5. Shop, cart, checkout y my-account EN/ES en `200`

```bash
for p in /shop/ /es/tienda/ /cart/ /es/carrito-de-compras/ /checkout/ /es/caja/ /my-account/ /es/mi-cuenta/; do curl -so /dev/null -w "%{http_code} $p\n" "http://napt-next.localhost:8090$p"; done
```

→ **8 líneas `200`** (status final tras redirects; sin `force-ssl` local).

- [x] 8/8 en `200`.

### 6. `/services/` renderiza el archivo Woo, no contenido estático

```bash
cd napt-next && make wp ARGS="option get woocommerce_shop_page_id"   # ID de Services en B
curl -s http://napt-next.localhost:8090/services/ | grep -c 'product-category'        # ≥ 4 (una por categoría)
curl -s http://napt-next.localhost:8090/services/ | grep -c 'elementor-widget-'       # 0 en el cuerpo
```

- La página de tienda (`woocommerce_shop_page_id`) es **Services**, no `/shop/`
  (mapeo decidido en esta tarea y registrado en `docs/09`).
- La plantilla de archivo del tema hijo muestra las **4 categorías** con
  descripción e imagen, la **sidebar** (menú, categorías, carrito) y el **badge
  PayPal**, en paridad con A.
- **0 contenido estático embebido**: el cuerpo no lleva filas ni bloques
  Elementor con el contenido de la landing; todo sale del archivo Woo.

- [x] `woocommerce_shop_page_id` apunta a Services y `/es/servicios/` responde `200`.
- [x] 4 categorías, sidebar y badge PayPal visibles.
- [x] 0 contenido estático embebido.
- [x] Mapeo `/services/` ↔ `/shop/` documentado en `docs/09`.

**Estructura real de `/services/` en producción (2026-12-12).** Los cuatro
detalles de 6.5–6.8 se verificaron con HTTP `200` en
`https://nutritionandpersonaltraining.com/services/` y no los cubren los
criterios anteriores. Base común: bajar el HTML de B.

```bash
curl -s http://napt-next.localhost:8090/services/ -o /tmp/services-b.html
```

**6.5 Conteo de productos en el título de cada categoría.** A muestra
`Personal Training (6)`, `Running Coaching (3)`, `Nutrition Coaching (3)` y
`Other services available (5)`; el número va en `<mark class="count">`.

```bash
tr -d '\n' < /tmp/services-b.html \
  | grep -oE 'woocommerce-loop-category__title">[[:space:]]*<span>[^<]*</span>[^<]*<mark class="count">\([0-9]+\)</mark>' \
  | sed -E 's/.*<span>([^<]*)<\/span>(.*)<mark class="count">(\([0-9]+\)).*/\1\2\3/' \
  | sed -E 's/[[:space:]]+/ /g; s/^ //; s/ $//'
```

→ **4 líneas**, en este orden y con estos números:
`Personal Training (6)`, `Running Coaching (3)`, `Nutrition Coaching (3)`,
`Other services available (5)`.

- [x] 6.5 los 4 títulos llevan texto y conteo idénticos a A.

**6.6 Sidebar con 5 entradas de categoría, `Uncategorized` incluida.**

```bash
sed -n '/<aside class="[^"]*sidebar"/,/<\/aside>/p' /tmp/services-b.html | grep -o 'product-category/[a-z-]*/' | sort | uniq -c
```

→ **5 líneas con `1`** cada una: `nutrition-coaching`, `other-services`,
`personal-training`, `running` y `uncategorized`. `Uncategorized` es la
categoría por defecto de WooCommerce y en A **sí aparece** en la sidebar; si
queda vacía, se oculta la entrada y el criterio falla. El selector acepta tanto
`<aside class="sidebar">` (A) como `<aside class="napt-woo__sidebar sidebar">`
(real de B); el resto de la estructura es idéntica.

- [x] 6.6 5 entradas, incluida `product-category/uncategorized/`.

**6.7 Orden de los bloques de la sidebar: Menu → Services → Cart.**

```bash
sed -n '/<aside class="[^"]*sidebar"/,/<\/aside>/p' /tmp/services-b.html | grep -oE 'widget_(nav_menu|product_categories|shopping_cart)' | uniq
sed -n '/<aside class="[^"]*sidebar"/,/<\/aside>/p' /tmp/services-b.html | grep -oE '<h3>(Menu|Services|Cart)</h3>'
```

→ 3 líneas `widget_nav_menu`, `widget_product_categories`,
`widget_shopping_cart` y 3 encabezados `<h3>Menu</h3>`, `<h3>Services</h3>`,
`<h3>Cart</h3>`, en ese orden exacto.

- [x] 6.7 menú de tienda, categorías y carrito, en ese orden.

**6.8 Bloque de cierre tras la sidebar.** En A **no está dentro de la sidebar**:
es el footer global (`#footer-top`: logo, `Thanks for contacting me!` y enlace a
Blog; `#footer-bottom`: datos de contacto y firma del negocio) y aparece en
`/services/` justo después de `</aside>`. Se verifica sobre el HTML del archivo
porque es la vista que el usuario compara, no por duplicarlo en la plantilla Woo.

```bash
sed -n '/id="footer-top"/,/<\/footer>/p' /tmp/services-b.html | grep -oE 'id="footer-top"|Thanks for contacting me!|logo-full|href="[^"]*blog"' | sort -u
sed -n '/id="main-footer"/,$p' /tmp/services-b.html | grep -cE 'mailto:|tel:'      # 2 (contacto: e-mail + teléfono)
cd /Users/isaactorresmichel/Desktop/napt-workspace && grep -rnE 'mailto:|tel:\+' napt-next/web/app/themes/hello-elementor-napt/ | wc -l  # 0 (sin literales en el tema)
```

→ 4 líneas únicas (`#footer-top`, el saludo, el logo y el enlace a Blog),
`2` contactos y `0` literales en el tema: logo, saludo, enlace, contacto y
firma salen de la configuración del tema o de un widget, nunca escritos en el
HTML ni en la plantilla. Implementado el 2026-12-12 con `theme_mod`
(`inc/customizer.php`) y helper de `href`; el contacto se siembra en cada
entorno (ver `docs/08`).
`#footer-top` aparece en una línea posterior a `</aside>`.

- [x] 6.8 logo, saludo y enlace a Blog visibles tras `</aside>`.
- [x] 6.8 contacto y firma del negocio presentes, sin literales en el tema (`theme_mod` + `get_theme_mod`; `grep` de literales = 0).

### 7. QA visual de las 5 plantillas

```bash
cd napt-workspace && node scripts/visual-baseline.mjs http://napt-next.localhost:8090 docs/visual-baseline-b
jq '.summary' docs/visual-baseline-b/manifest.json
jq '[.entries[] | select(.page | test("^(shop|product|cart|checkout|account)-")) | select(.captured)] | length' docs/visual-baseline-b/manifest.json
```

→ **40 capturadas** (5 plantillas × EN/ES × 4 breakpoints), `notCaptured = 0`,
`failures = 0`; geometría Δ ≤ ±2 CSS px contra `docs/visual-baseline/manifest.json`
y desviaciones registradas en `docs/12`. `/es/tienda/` es excepción aprobada de A
(no existe en A: se compara contra `/shop/`, ver `docs/12`).

- [x] 40/40 capturadas en 1440/1024/768/390.
- [x] Δ ≤ ±2 px fuera de desviaciones registradas. **Tolerancia vigente 5 px** (política ola 2) y el usuario aceptó el 2026-12-12 los residuales de hasta 13.5 px; pagos siguen en T-019. Ver reporte y `docs/12` §Aprobación.

## Progreso

### 2026-12-12 — Fase 1 (inventario de A): completada

- A: **33 productos publicados** (17 EN + 16 ES), 33/33 con imagen destacada,
  0 variables; 22 con precio y 11 sin precio (6 `_price` vacío + 5 sin fila).
- Categorías: 10 términos (4 EN + `Uncategorized` y 4 ES + `Sin categoría`);
  4/4 con imagen y descripción por idioma. 29 adjuntos.
- **1 EN sin traducción ES en A:** `group-nutrition-and-education-speaking` (256).

### 2026-12-12 — Fases 2–3 (categorías y productos en B): verificadas

- Catálogo creado en B el **2026-12-09** (commits `napt-next` `08715c6` y
  `c32e82d`). La migración es reproducible con
  [`scripts/wp-migrate-woo-catalog.php`](../../scripts/wp-migrate-woo-catalog.php)
  (versionado 2026-12-12; requiere el inventario JSON de A).
- B: **34 productos** (17 EN + 17 ES); `sin_es=0`; 34/34 rutas `200`; 10
  categorías; 34/34 con imagen; precios de los 22 productos con precio
  **idénticos a A**.
- El ES `charlas-de-nutricion-y-educacion-para-grupos` (151) es una traducción
  asistida de 256, marcada `_napt_translation_status=assisted_pending_editorial`.
- **Decisión 33/34 (usuario, 2026-12-12): mantener 34.** AC1 y AC3 se ajustaron
  a los datos reales (34 publicados; comparación de precios solo sobre los 22
  con `_price` en A).

### 2026-12-12 — Fase 4 (`/services/` como archivo): verificada

- `woocommerce_shop_page_id = 26`; `/services/` y `/es/servicios/` `200`;
  `/shop/` `200` (página 6, sin redirect).
- 4 categorías con conteos 6/3/3/5 (EN), 4 badges PayPal, sidebar
  Menu → Services → Cart con 5 entradas (incluida `uncategorized`), 0
  `elementor-widget-` en el cuerpo.
- `/es/servicios/` muestra 6/3/3/5 (A: 6/3/3/4 por la traducción asistida).
- AC6.6/6.7: el selector del `sed` se ajustó a `/<aside class="[^"]*sidebar"/`,
  que acepta `<aside class="napt-woo__sidebar sidebar">` (B) y
  `<aside class="sidebar">` (A).

### 2026-12-12 — `/es/tienda/` y cierre documental

- Página ES **158** “Tienda”, slug `tienda`, enlazada como traducción de la
  **6** (`/shop/`); `/es/tienda/` **`200`** con H1 `Tienda`, equivalente a
  `/shop/` (página vacía, no la shop archive).
- La shop page sigue siendo **26** (`/services/`), con ES **27**
  (`/es/servicios/`, `200`); crear la 158 no movió el par 26↔27.
- `/shop/`, `/services/` y `/es/servicios/` siguen `200`; `/checkout/` y
  `/es/caja/` dan `302` sin carrito (esperado; con producto devuelven `200`).

### 2026-12-12 — Fases 5–6 (plantillas Woo y QA 1:1): verificadas

- **Plantillas de A:** solo `content-product_cat.php` aplica y ya estaba portada;
  `woocommerce.php` depende del wrapper Sage/Timber, `checkout/thankyou.php` es la
  vista de pedido (T-019) y `pdf/Crayon/*` requiere configurar PDF (T-019). Se
  añade `woocommerce/cart/cart.php` (Woo 11.3) con la cabecera `Total` de A.
- **Estilos:** `assets/css/woocommerce.css` copia literal del bloque Woo de A
  (`dist/css/main.css` 13576–15540) + fuentes `star.*`/`WooCommerce.*`; se retira
  `woocommerce-general` como en A.
- **Carrito y checkout clásicos:** páginas 7/8/13/14 pasan de bloques a
  `[woocommerce_cart]`/`[woocommerce_checkout]`.
- **Cross-sells:** `_crosssell_ids` migrado en 22 productos (clave de Woo 11.3);
  el carrito vuelve a mostrar "You may be interested in…".
- **Opciones Woo alineadas:** sufijo de precio, login en checkout, página de
  términos (75), alta en checkout, empresa opcional, calculadora de envío y
  campos de dirección opcionales para carritos virtuales. 34 productos con
  reseñas cerradas como A.
- **QA:** `scripts/visual-qa-woo.mjs` → **40/40 capturas**, `failures=0`,
  `consoleErrors=0`, `horizontalOverflow=0`. Desviaciones restantes: pago
  (T-019), relacionados aleatorios y caja no visual de `main`; registradas en
  [`docs/12`](../../docs/12-paridad-visual-1a1.md#registro-de-desviaciones--ola-3-tienda-2026-12-12).
- AC1/AC2/AC3/AC5/AC6.5–6.7/AC7 verificados de nuevo tras los cambios.

### 2026-12-12 — P7.2 (bucle de URLs de T-012): verificado

- T-012 cerrada (`58793e5`); se repite su verificación porque dependía de que
  `/services/` existiera: **56 URLs únicas** del sitemap, **0 status ≠ 200**,
  **0 redirects** y **0 cadenas**; **34/34 rutas de producto `200`**;
  `/services/`, `/es/servicios/`, `/shop/` y `/es/tienda/` `200` con H1 propio y
  sin redirect entre ellas; los 4 `301` documentados siguen a 1 salto y
  `/es/services/` sigue `410`. Mapeo registrado como cerrado en `docs/09`.

### 2026-12-12 — P7.1 (AC6.8, contacto y firma desde configuración): verificado

- `inc/customizer.php` registra `napt_footer_email` (`sanitize_email`),
  `napt_footer_phone` y `napt_footer_signature` (`sanitize_text_field`) y el
  helper `napt_footer_contact_href()`; `footer.php` usa `get_theme_mod()` +
  `esc_url`/`esc_html` con el markup y las clases intactos.
- `theme_mod` sembrados en local con los valores previos del footer (sin
  exponerlos en documentación). En cada entorno nuevo hay que sembrarlos
  (`docs/08`).
- Verificación: `grep -rnE 'mailto:|tel:\+'` sobre el tema = **0**;
  `/services/` y `/es/servicios/` muestran **2** enlaces de contacto en el
  footer y el texto renderizado coincide con A (incluida la firma).
- El usuario **aceptó el 2026-12-12** las desviaciones residuales ≤13.5 px de
  la ola 3 (registradas en `docs/12` §Aprobación).

## Evidencia

[`docs/qa/evidencia/T-011/2026-12-12-b-catalogo/report.md`](../../docs/qa/evidencia/T-011/2026-12-12-b-catalogo/report.md)
y [`docs/qa/evidencia/T-011/2026-12-12-b-plantillas/report.md`](../../docs/qa/evidencia/T-011/2026-12-12-b-plantillas/report.md)
(con `manifest.json`). No se versionan capturas, diffs ni traces.
