# Auditoría WooCommerce / checkout / PDF — C-07-07 y C-07-08

- **Fecha:** 2026-12-13
- **Alcance:** solo lectura. A vs C, tema, templates, páginas Woo, HPOS, checkout y PDF.
- **Método:** lectura de archivos, `SELECT` en la BD de A y WP-CLI de solo lectura en C. Sin escrituras, plugins, regeneraciones ni cambios de tema.
- **Resultado:** auditoría **100% completada**. C-07-07 y C-07-08 quedan **bloqueados** por gaps de PDF, coming soon y checkout sin validar.

## Versiones y HPOS

| Dato | A | C |
|---|---|---|
| WooCommerce | 3.6.4 | 11.3.1 |
| PHP | 7.2.34 | 8.4.28 |
| PDF Invoices & Packing Slips | 2.2.14 (activo) | **no instalado** |
| HPOS | no; 72 pedidos en posts | sí; compatibility off; 0 pedidos |
| Tablas de pedidos | `wp_posts` / `wp_postmeta` | `wp_wc_orders` / `wp_wc_orders_meta` |

C: `wp wc hpos status` → HPOS enabled yes, compatibility mode no, unsynced 0. No hay pedidos de prueba.

## Páginas Woo y D-23

| Página | A | C |
|---|---|---|
| Shop archive | **30 Services** → `/services/` | **5 Shop** → `/shop/` |
| Página “Shop” vacía | 126 → `/shop/` | 75 “Services” → `/services/` |
| Cart | 127, `[woocommerce_cart]` | 6, mismo shortcode |
| Checkout | 128, `[woocommerce_checkout]` | 7, mismo shortcode |
| My account | 129, `[woocommerce_my_account]` | 8, mismo shortcode |
| Terms | 132; opción `woocommerce_terms_page_id=132` | 82; **opción vacía** |

**D-23 está invertido:** A publica el catálogo en `/services/` y deja `/shop/` como página vacía; C publica el catálogo en `/shop/` y deja `/services/` como página normal vacía. Impacto SEO, menús y 1:1.

Además, C no define `woocommerce_shop_page_display` ni `woocommerce_category_archive_display`; A usa `subcategories` y `both`.

## Templates y hooks

| Template | A | C |
|---|---|---|
| `checkout/thankyou.php` | override **3.0.0**, 92 líneas | core **11.2.0**, 105 líneas |
| `content-product_cat.php` | override **2.6.1**, 67 líneas | core **4.7.0**, 57 líneas |
| `checkout/order-received.php` | no usado | core **8.8.0** |
| `woocommerce.php` | 1 línea (`woocommerce_content()`) | 13 líneas con `get_header()`/`get_footer()` |
| `page-checkout.php` | existe (7 líneas) | **no existe** |
| PDF Crayon | 5 archivos en el tema | **no existe** |

Gaps concretos:

- A `thankyou.php` añade **Invoice status** (`:71-74`) y **Print** (`:90`), y usa `woocommerce_thankyou_{method}`/`woocommerce_thankyou` (`:81-82`). No usa `woocommerce_before_thankyou` ni `order-received.php`. El core C sí (`thankyou.php:28,59,96-97`).
- A `content-product_cat.php` envuelve en `div.thumbnail` (`:34`) y `div.content` (`:43`) y añade badge PayPal (`:56`). El core C no tiene ese markup (`content-product-cat.php:15-55`).
- El SCSS legacy copiado a C espera ese markup: `assets/scss/layouts/_woocommerce.scss:56,73,117`. Sin override, el layout de categorías y el badge no se renderizan.
- A tiene hooks de tema en `lib/setup.php:121-145` (título/descripción de categoría), elimina `woocommerce-general` (`:168`) y muestra sidebar en `is_woocommerce()` (`:150-160`). C no replica ninguno.
- C `woocommerce.php:7-13` no imprime `sidebar-primary`; A lo hace vía `base.php:26-30`. En C `/services/` es `page-id-75` sin sidebar; en A `/services/` es `archive-product` con `<aside class="sidebar">`.

## PDF

A:

- Plugin `woocommerce-pdf-invoices-packing-slips` **2.2.14**, activo.
- Plantilla **Crayon** en el tema; `template_path` absoluto de producción.
- Configuración: letter, logo 159, numeración `[invoice_year] -` con padding 6 y reset anual, email/teléfono visibles, packing slip activo. **No se copian nombre, dirección, email ni teléfono.**
- Plantillas Crayon usan global `$wpo_wcpdf` (`invoice.php:2`, `packing-slip.php:1`); el plugin moderno usa `$this` (`templates/Simple/invoice.php:2`).
- `includes/wcpdf-functions.php:23` usa `get_post_status()` → riesgo HPOS.
- El plugin solo engancha `woocommerce_my_account_my_orders_actions` (`class-wcpdf-frontend.php:17`); no hay hook de thankyou.

C:

- Sin plugin, sin opciones `wpo_wcpdf*`, sin `woocommerce/pdf/`, sin overrides.
- **C-07-07 bloqueado**: no se debe instalar ni portar Crayon sin decisión de versión/estrategia.

## Checkout, HPOS y estado runtime

- Shortcodes legacy idénticos en A y C: cart, checkout y account. No hay checkout blocks.
- Endpoints idénticos: `order-received`, `order-pay`, `orders`, `view-order`.
- C: `woocommerce_coming_soon=yes` y `woocommerce_store_pages_only=yes`.
  - `/shop/` y `/cart/` responden 200 pero muestran **coming soon**.
  - `/checkout/` responde **302 → /cart/** (carrito vacío y luego coming soon).
  - `/my-account/` responde 200 normal.
- A: `/services/` 200 archive, `/shop/` 200 página, `/cart/` 200, `/checkout/` 302, `/my-account/` 200.
- A tiene 72 pedidos legacy; C tiene 0. **No hay compra de prueba ni validación end-to-end.**

## Gaps y riesgos

| ID | Severidad | Hallazgo |
|---|---|---|
| F-01 | blocker | Coming soon/store pages only bloquea shop, cart y checkout en C. |
| F-02 | high | D-23 invertido: A `/services/` vs C `/shop/`. |
| F-03 | high | Falta override de `thankyou.php`: se pierden Invoice status, Print y hooks legacy. |
| F-04 | high | Falta override de `content-product_cat.php`: se pierden wrappers, badge PayPal y layout. |
| F-05 | high | C no replica hooks Woo de A (categorías, CSS general, sidebar). |
| F-06 | high | C no imprime `sidebar-primary` en páginas Woo. |
| F-07 | high | PDF no instalado; Crayon 2.2.14 no es portable a plugin moderno sin reescritura. |
| F-08 | medium | `woocommerce_terms_page_id` vacío en C; A usa 132. |
| F-09 | medium | Faltan opciones de display de shop/categorías en C. |
| F-10 | low | C no tiene `page-checkout.php`. |
| F-11 | high | PayPal Express activo en A; ausente en C. |
| F-12 | medium | HPOS en C vs PDF/templates antiguos de A; validar integración. |
| F-13 | medium | C carga `woocommerce-general-css`; A lo elimina. |
| F-14 | medium | `thankyou.php` de A no escapa el texto del filtro y pierde hooks/email del core. |
| F-15 | medium | Badge PayPal de A usa `get_template_directory_uri()`; en child resolvería al padre. |
| F-16 | low | `style.css` de Crayon empieza con apertura PHP y el `template_path` es absoluto. |
| F-17 | medium | C no tiene pedidos ni checkout validado; A tiene 72 pedidos legacy. |

## Deferred (no corregir en esta tarea)

1. Decidir si C-07-08 desactiva coming soon/store pages only para QA.
2. Decidir D-23 (`/services/` vs `/shop/`) y redirects.
3. Decidir si se porta `thankyou.php` actualizado a 11.x/HPOS o se acepta el core.
4. Decidir si se porta `content-product_cat.php` y se corrige la ruta del badge PayPal, o se adapta el SCSS.
5. Decidir si C replica hooks Woo de A y el sidebar en páginas Woo.
6. Elegir versión de PDF Invoices y estrategia de plantillas Crayon.
7. Mapear `woocommerce_terms_page_id` y opciones de display.
8. Decidir PayPal y alcance de C-07-06/C-07-08.
9. Ejecutar compra de prueba con HPOS y verificar order-received, PDF y emails.

## Evidencia y estado

- `wp wc hpos status`; `SHOW TABLES LIKE 'wp_wc_orders%'`; conteos de pedidos (solo agregados).
- `curl` de `/services/`, `/shop/`, `/cart/`, `/checkout/`, `/my-account/` en A y C.
- `grep`/`nl` de templates y `functions.php`; `diff -q` de SCSS (idénticos).
- A/B sin cambios: `git -C napt-legacy status` y `git -C napt-next status` limpios.
- No se escribió en BD, no se instalaron plugins, no se regeneró nada, no se tocó HTML/tema/compose.
