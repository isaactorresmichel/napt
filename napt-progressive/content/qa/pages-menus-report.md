# Auditoría páginas, posts, menús y widgets — napt-progressive

**Fecha:** 2026-12-14T05:50:04.170Z · **Alcance:** solo lectura · **Sitio:** http://napt-progressive.localhost:8100
**Fuentes:** `content/manifest/{pages,menus,options}.json` (A) vs WordPress en vivo (SQL `SELECT`, `wp` de lectura).

## Resultado

| Área | Esperado | En vivo | Coinciden | Diferencias |
|---|---:|---:|---:|---:|
| Páginas legacy | 21 | 21 | 21/21 SHA | 0 |
| Posts legacy | 2 | 2 | 2/2 SHA | 0 |
| Menús | 5 | 5 | 5/5 items | idioma 0/5 |
| Sidebars / widgets | 3 / 7 | 3 / 7 | 7/7 settings | 0 (IDs renumerados) |
| Opciones | 15 | 15 | 13 | 2 |

- **23/23 objetos legacy con SHA idéntico a A** (21 páginas + 2 posts), mismo slug, estado y plantilla.
- Idiomas por objeto: **23/23** coinciden con el manifest (11 páginas EN, 10 ES, 2 posts EN).
- Menús: **5/5** con los **23/23 items** en orden, tipo, etiqueta y destino. Sin jerarquía (parent 0).
- Widgets: **3/3** sidebars y **7/7** widgets con posición y settings idénticos; solo cambian los IDs de instancia.

## Opciones verificadas

| Opción | A | En vivo | Estado |
|---|---|---|---|
| `show_on_front` | page | page | OK |
| `page_on_front` | 15 | 72 | OK |
| `page_for_posts` | 18 | 73 | OK |
| `permalink_structure` | /%postname%/ | /%postname%/ | OK |
| `WPLANG` | en_CA | en_CA | OK |
| `blog_public` | true | 1 | OK |
| `woocommerce_shop_page_id` | 30 | 5 | **difiere** |
| `woocommerce_terms_page_id` | 132 | (vacío) | **difiere** |
| `woocommerce_cart_page_id` | 127 | 6 | OK |
| `woocommerce_checkout_page_id` | 128 | 7 | OK |
| `woocommerce_myaccount_page_id` | 129 | 8 | OK |
| `woocommerce_currency` | USD | USD | OK |
| `woocommerce_currency_pos` | left | left | OK |
| `woocommerce_calc_taxes` | true | yes | OK |
| `woocommerce_enable_guest_checkout` | true | yes | OK |

`blog_public` vale 1 en BD como en A; el `mu-plugin bedrock-disallow-indexing` fuerza noindex efectivo en este entorno.

## Contenido preexistente y defaults

| ID | Tipo | Título | Estado | Origen |
|---|---|---|---|---|
| 1 | post | Hello world! | publish | WordPress default |
| 2 | page | Sample Page | publish | WordPress default |
| 3 | page | Privacy Policy | draft | WordPress default |
| 9 | page | Refund and Returns Policy | draft | WooCommerce default |

- **Hello world!** tiene 1 comentario aprobado (default de WordPress; no se reproduce autor ni correo).
- **Refund and Returns Policy** es página draft default de WooCommerce; **Privacy Policy** es la draft default de WordPress.
- Las páginas default de Woo (5 shop, 6 cart, 7 checkout, 8 my-account) se reutilizaron con `_napt_legacy_id` 126–129 y SHA idéntico a A.
- Placeholder default de Woo: adjunto 4, `2026/12/woocommerce-placeholder.webp` (extra frente al manifest de medios).
- Categorías default vacías: `uncategorized` (category 1, 3 entradas), `uncategorized-es` (30), `product_cat` 15 y 34.

## Discrepancias (no corregidas)

| ID | Área | Hallazgo | Acción |
|---|---|---|---|
| PM-01 | options | A apunta a la página 30 Services (/services/); C apunta a la página 5 Shop (/shop/, legacy 126). En A /services/ se renderiza como archivo de producto; en C el archivo cae en /shop/. | Deferred; no se corrige en esta auditoría. |
| PM-02 | options | A: 132 (terms-and-conditions). C: vacío, aunque la página 82 (legacy 132) existe y está publicada. | Deferred; no se corrige. |
| PM-03 | content | Hello world! (post, publish, 1 comentario), Sample Page (page, publish), Privacy Policy (draft) y Refund and Returns Policy (draft) no existen en A. | Deferred; sin borrar ni despublicar desde esta auditoría. |
| PM-04 | menus | Los 5 menús de C no tienen idioma asignado (sin término language), mientras A tiene en/es en 3, 23, 64 y 112. Los widgets nav_menu-1/2 y de carrito sí llevan pll_lang. | Deferred a C-09-02; no se asigna idioma desde aquí. |
| PM-05 | menus | A solo registra primary_navigation (EN=3, ES=64) y publica Shop/Tienda/Social por widgets. C añade social_navigation y asigna el menú 20 ahí (y en social_navigation___es); el menú ES 23 queda en primary_navigation___es. | Deferred; sin cambios. |
| PM-06 | menus | Los items de menú de tipo post_type tienen post_title vacío en BD; WordPress resuelve la etiqueta del objeto al renderizar. Las etiquetas resueltas coinciden con A (23/23). | Sin acción. |
| PM-07 | widgets | Los 7 widgets conservan posición, tipo y settings, pero cambian de ID (nav_menu-5→1, nav_menu-6→2, categories-2→1, cart-2/3→1/2, footer nav_menu-2→3, contact nav_menu-3→4). | Sin acción. |
| PM-08 | content | Quedan Uncategorized (category 1, 3 entradas), Uncategorized ES (30, 0), product_cat Uncategorized (15, 0) y uncategorized-es (34, 0). | Deferred; sin borrar. |
| PM-09 | options | Valor en BD 1 (igual que A); el mu-plugin bedrock-disallow-indexing fuerza noindex efectivo en este entorno. | Sin acción; revisar en C-09-07. |

## Evidencia

```text
SQL wp_posts (23 legacy) sha256 vs manifest            -> 23/23 match
SQL slug/status/_wp_page_template/_napt_legacy_*        -> 23/23 match
SQL language (taxonomy language)                       -> 23/23 match
SQL nav_menu 5 términos / nav_menu_item 23             -> 5/5, 23/23 match
wp widget list sidebar-primary|sidebar-footer|contact  -> 5+1+1 = 7
wp option get show_on_front|page_on_front|page_for_posts|WPLANG|permalink_structure -> OK
wp option get woocommerce_shop_page_id (5) / terms (vacío) -> difiere de A
wp plugin list                                         -> polylang-pro 3.9.2 y polylang-wc 2.3 activos
```

Sin cambios en `napt-legacy`, `napt-next` ni en el sitio en vivo: solo se crearon `content/qa/pages-menus-report.json`, `pages-menus-summary.json` y este informe.
