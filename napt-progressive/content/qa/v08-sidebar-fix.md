# V-08 — Sidebar activa con paridad 1:1 A (Shop/Tienda)

**Fecha:** 2026-12-14 · **Alcance:** solo BD/widgets de C · sin tema/compose/HTML/A/B · sin rebuild.

## Resultado

**V-08 cerrado:** `sidebar-primary` usa **Shop (22)** en EN y **Tienda (24)** en ES, replicando A. Producto EN/ES y services muestran el sidebar con los mismos ítems que A.

## Settings finales

| Widget | Orden | Settings |
|---|---:|---|
| `nav_menu-1` | 1 | `{title:"Menu", nav_menu:22, pll_lang:"en"}` → **Shop** |
| `nav_menu-2` | 2 | `{title:"Menu", nav_menu:24, pll_lang:"es"}` → **Tienda** |
| `woocommerce_product_categories-1` | 3 | sin cambios |
| `woocommerce_widget_cart-1` | 4 | sin cambios (EN) |
| `woocommerce_widget_cart-2` | 5 | sin cambios (ES) |

Cambios aplicados: `nav_menu-1` 21 → **22**; `nav_menu-2` 23 → **24**. Título `Menu`, `pll_lang` y orden intactos.

## Referencia A

- `sidebar-primary`: `nav_menu-5` → Shop (23, `pll_lang=en`), `nav_menu-6` → Tienda (112, `pll_lang=es`), luego categorías y carritos.
- A no imprime `<aside>` en `/es/servicios/`; C sí lo imprime (objetivo V-08: sidebar activa).

## Evidencia (C vs A)

| URL | HTTP | Aside | Ítems del sidebar | vs A |
|---|---:|---|---|---|
| `/product/personal-training-one-on-one-10-sessions/` | 200 | sí | My account, Cart, Terms and conditions + categorías | **igual** |
| `/es/product/una-persona/` | 200 | sí | Mi cuenta, Carrito de compras, Términos y condiciones + categorías | **igual** |
| `/services/` | 200 | sí | My account, Cart, Terms and conditions + categorías | **igual** |
| `/es/servicios/` | 200 | sí | Mi cuenta, Carrito de compras, Términos y condiciones + categorías | A sin aside; C activa |

`wp widget list sidebar-primary` confirma `nav_menu-1 → 22` y `nav_menu-2 → 24`; `sidebars_widgets.sidebar-primary` conserva el orden.

## Notas

- Sin rebuild; sin cambios en tema, compose, HTML ni A. `git status` de A/B limpio.
- Persiste issue preexistente: el ítem ES “Servicios” del menú 23 apunta a `/es/services/` (301 a `/services/`), fuera de V-08.

JSON: `v08-sidebar-fix.json`.
