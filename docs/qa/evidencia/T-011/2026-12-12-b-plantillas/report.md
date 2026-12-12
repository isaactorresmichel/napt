# T-011 — Plantillas Woo y QA visual 1:1 (fase 5–6)

- **Fecha:** 2026-12-12 (local).
- **Sitios:** A `http://napt-legacy.localhost:8080` (solo lectura); B `http://napt-next.localhost:8090`.
- **Versiones:** workspace `93077cc` + cambios de esta ejecución; `napt-next` `d0bbf37` + cambios (tema, cart.php, opciones Woo).
- **Alcance:** plantillas Woo del tema hijo, carrito/checkout clásicos, QA de 40 capturas.
- **Veredicto:** **pasa** (AC1–AC7). 40/40 capturas, 5 plantillas EN/ES correctas
  y AC6.8 resuelto con `theme_mod`.

## 1. Plantillas de A y decisión

A solo sobreescribe cuatro rutas Woo (`napt-legacy/public/content/themes/napt/woocommerce/`):

| Plantilla de A | En B | Decisión |
|---|---|---|
| `woocommerce/content-product_cat.php` | `hello-elementor-napt/woocommerce/content-product_cat.php` | Portada (ya existía); markup equivalente: `thumbnail`, `content`, `h2` con `<span>`, `<mark class="count">`, descripción y badge PayPal |
| `woocommerce.php` (`woocommerce_content()`) | No | No aplica: en A lo envuelve Sage/Timber (`base.php`); en B la misma vista se compone con `archive-product.php` de WooCommerce + hooks de `inc/woocommerce.php` (`napt-woo__layout`, sidebar) |
| `woocommerce/checkout/thankyou.php` (Woo 3.0) | No | No aplica a T-011: es la página "order received", ligada a pedidos/PayPal de T-019; el template de Woo 11 se mantiene |
| `woocommerce/pdf/Crayon/*` (PDF Invoices Pro) | No | No aplica: la ruta `template_path` de A apunta a Crayon y B no tiene PDF configurado (sin pedidos); se conserva en A para T-019 |
| — | `woocommerce/cart/cart.php` (nuevo) | Copia de Woo 11.3 con un solo cambio: cabecera `Total` como A (Woo 11 usa `Subtotal`) |

Estilos: `assets/css/woocommerce.css` es la copia literal del bloque Woo compilado
de A (`dist/css/main.css`, líneas 13576–15540) más `star.*` y `WooCommerce.*` en
`assets/fonts/`. Se replica la retirada de `woocommerce-general` de A
(`inc/woocommerce.php`), de modo que tablas, avisos, botones y formularios usan la
hoja de A.

## 2. Cambios funcionales aplicados

| Punto | Detalle |
|---|---|
| Carrito y checkout clásicos | Páginas 7/8 (EN) y 13/14 (ES) pasan de bloques a `[woocommerce_cart]` / `[woocommerce_checkout]`, como A |
| Cross-sells | Migrada la meta `_crosssell_ids` (clave que usa Woo 11.3) de los 22 productos que la tienen en A, con IDs de B; el carrito vuelve a mostrar "You may be interested in…" |
| Opciones Woo | `woocommerce_price_display_suffix`, `enable_checkout_login_reminder`, `terms_page_id=75`, `enable_signup_and_login_from_checkout`, `registration_generate_password`, `checkout_company_field=optional`, `enable_shipping_calc=no` |
| Checkout virtual | `woocommerce_checkout_fields`: dirección opcional para carritos virtuales (solo nombre, apellidos y e-mail obligatorios), como A |
| Reseñas | 34 productos con `comment_status=closed` como A (elimina la pestaña "Reviews") |
| CSS | layout `page-header`+`page-content` de carrito/checkout/cuenta, `/shop/` y `/es/tienda/` a ancho completo, tipografía base 15 px, `th/td` 1.42857, imágenes `vertical-align: middle`, inputs 15 px, panel de tabs con borde transparente, sin filas alternas, cupón en línea, botón de cupón sin `min-width` en móvil |

## 3. QA visual (AC7)

```bash
node scripts/visual-qa-woo.mjs http://napt-legacy.localhost:8080 \
  http://napt-next.localhost:8090 docs/qa/evidencia/T-011/2026-12-12-b-plantillas \
  /tmp/napt-t011-shots
```

`manifest.json` (40 entradas de B + 36 de A):

| Métrica | Valor |
|---|---|
| B capturadas | **40/40** (`shop`, `product`, `cart`, `checkout`, `account` × EN/ES × 1440/1024/768/390) |
| A capturadas | 36 (no existe `shop-es` en A) |
| `failures` | **0** |
| Status | **200** en las 40 |
| `consoleErrors` | **0** (se sirve `assets/images/icons/loader.svg` que faltaba) |
| `horizontalOverflow` | **0** |
| Regiones presentes en un solo lado | **0** |
| Deltas > 5 px | 136, todas clasificadas abajo |

### Desviaciones clasificadas

| Grupo | Regiones | Δ máx. | Causa | Clasificación |
|---|---|---|---|---|
| Pago (T-019) | `checkout/payment`, `checkoutForm`, `checkout/main`, `checkout/footer`, `checkout/cartTable`, `cart/cartTotals`, `product/sidebar`, `product/tabs*`, `product/products`, `product/relatedHeading`, `product/footer` (≤768) | 208 px | A muestra PayPal Express (botones en producto/carrito) y Cash on delivery; B aún no tiene pasarelas configuradas (mensaje "no available payment methods") | **Diferida a T-019** (delegada por el usuario). Al activar pasarelas se repite este QA |
| Productos relacionados | `cart/products`, `cart/categoryCard`, `product/products`, `product/categoryCard`, `product/main` | 93 px | A sirve relacionados aleatorios (`orderby=rand`); conjunto y alturas de tarjeta distintos | **Aceptada** (docs/12: solo se compara presentación, no conjunto) |
| Caja no visual | `cart/main`, `account/main` (≤768) | 79 px | A aplica margen al wrapper y B padding a `main`; se mide caja de contenido y el contenido coincide (`page-header`, H1, formulario, footer Δ ≤ 1.5) | **Aceptada** (wrapper transparente) |
| Residual responsive | `cart/cartTable`, `cart/cartForm` (≤768), `cart/totalsTable` (390), `shop/footer` ES 390 | 6 / 13.5 / 21.9 px | Fila de tabla responsive +6 px; posición del bloque de totales tras el cupón; footer ES es 21.9 px más alto que el EN de referencia (texto ES más largo) | **Aceptada** ≤6 px; footer ES y totales justificados por longitud de texto, sin cambio de estructura |
| Etiqueta de columna | `cart` | — | Cabecera `Total` (A) recuperada con `cart.php`; Woo 11 usa `Subtotal` | **Corregida** |

## 4. Criterios de aceptación

| AC | Resultado |
|---|---|
| AC1 34 productos | ✅ `34` |
| AC2 `sin_es=0` | ✅ `sin_es=0` |
| AC3 precios | ✅ `diff` vacío, 22 filas por lado |
| AC4 34 rutas de producto | ✅ verificado en fase 1–4; sin cambios de slug |
| AC5 shop/cart/checkout/cuenta EN/ES | ✅ **8/8 `200`** (checkout EN/ES con producto en carrito) |
| AC6 `/services/` archivo Woo | ✅ 6/3/3/5, sidebar Menu→Services→Cart con `uncategorized`, 4 badges PayPal, 0 `elementor-widget-`; `/es/servicios/` `200` |
| AC6.8 contacto/firma sin literales | ✅ `theme_mod` (`inc/customizer.php`); 0 literales en el tema y 2 enlaces en el footer renderizado |
| AC7 40 capturas | ✅ 40/40, `failures=0`, desviaciones clasificadas arriba |
| Dependencia de cierre T-012 | ⏳ bucle de 56 URLs pendiente |

## 5. P7.2 — Bucle de URLs y mapeo `/services/` ↔ `/shop/` (2026-12-12)

T-012 está cerrada (`58793e5`); se re-ejecuta su verificación porque dependía de
que `/services/` existiera.

```bash
# purga de transients del sitemap y caché
wp eval 'DELETE _transient%sitemap%rank_math%; rocket_clean_domain()'
# 56 URLs únicas (post 5, page 15, product 35, category 2)
curl -s .../sitemap_index.xml  # → 4 sub-sitemaps, 200
while read -r u; do curl -s -o /dev/null -L -w "%{http_code} %{num_redirects} %{url_effective}\n" "$u"; done
# rutas de producto desde get_permalink() (34)
```

| Comprobación | Resultado |
|---|---|
| URLs únicas del sitemap | **56** (post 5, page 15, product 35, category 2) |
| Status ≠ `200` | **0** |
| Redirects (`num_redirects > 0`) | **0** |
| Cadenas (>1 salto) | **0** |
| Rutas de producto (`get_permalink`, 34 EN/ES) | **34/34 `200`**, 0 hops |
| `/services/`, `/es/servicios/`, `/shop/`, `/es/tienda/` | **`200`** cada una, H1 `Services`/`Servicios`/`Shop`/`Tienda`, sin redirect |
| Redirects documentados (`/es/`, `/sitemap.xml`, `/wp-login.php`, `/app/wp-login.php`) | **1 salto** cada uno, destino correcto |
| `/es/services/` (URL bloqueada) | **`410`** |
| URLs fuera del mapa | **0** |

Observación SEO menor: `/services/` aparece en `page-sitemap.xml` y en
`product-sitemap.xml` (shop page). Misma URL canónica `200`, sin redirect; no
bloquea. Mapeo registrado como **cerrado** en `docs/09`.

## 6. AC6.8 — contacto y firma desde configuración (2026-12-12)

- `inc/customizer.php`: `napt_footer_email` (`sanitize_email`),
  `napt_footer_phone` y `napt_footer_signature` (`sanitize_text_field`) +
  helper `napt_footer_contact_href()`; `footer.php` usa `get_theme_mod()` con
  `esc_url`/`esc_html` y el mismo markup/clases.
- `theme_mod` sembrados en local con los valores previos (no se documentan).
  `docs/08` recoge el sembrado obligatorio en cada entorno nuevo.

```text
grep -rnE 'mailto:|tel:\+' web/app/themes/hello-elementor-napt/ | wc -l   → 0
curl -s .../services/ | sed -n '/id="main-footer"/,$p' | grep -cE 'mailto:|tel:' → 2
texto del footer renderizado (contacto+firma) vs A                          → idéntico
```

## 7. Evidencia de estado

- Capturas y artefactos: `/tmp/napt-t011-shots/` (no versionado).
- `php -l` de `woocommerce/cart/cart.php`: sin errores.
- No se modificó A. Sin pedidos, pagos ni datos personales en esta ejecución.
