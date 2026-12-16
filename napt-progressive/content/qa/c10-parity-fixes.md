# Correcciones de paridad C-10 — D-83, D-84 y V-04 (GST)

**Fecha:** 2026-12-14 · **Alcance:** C (`napt-progressive`) + scripts de paridad del workspace. Sin cambios en A, `<title>`/Rank Math, `/es/tienda/`, compose ni plan C (`docs/19-plan-c.html` no editado).

## Resumen

| Tema | Estado | Cambio |
|---|---|---|
| D-83 Contact parallax EN/ES | **Completado** | `_thumbnail_id=48` y `dfiFeatured` en páginas 77 (`/contact/`) y 85 (`/es/contacto/`); la plantilla `template-contacto.php` ya renderiza `.contact-parallax` con `mountains.jpg` y textos traducidos |
| D-84 Home EN strong | **Completado** | `front-page.php` restaura el `<p>` del bloque 4 cuando el chunk de `ContentSplitter` abre con un inline (`<strong>`); CSS legacy aplica `display:inline` + `text-transform:uppercase` |
| V-04 GST en precios | **GST completado** | Opción `woocommerce_price_display_suffix` = `(GST not included / GST no incluido)` (mismo valor que A); sin tocar USD/CA:AB ni tasa GST 5% |
| D-85 `<title>` globales | **No tocado** | Sigue diferido a C-16 |

## Cambios aplicados en B/C

| Objeto | Campo | Antes | Después | Fuente A |
|---|---|---|---|---|
| page 77 `contact` | `_thumbnail_id` | — | **48** (`2017/03/mountains.jpg`) | page 36 → 74 |
| page 77 `contact` | `dfiFeatured` | — | `a:1:{i:0;s:0:"";}` | page 36 |
| page 85 `contacto` | `_thumbnail_id` | — | **48** (`2017/03/mountains.jpg`) | page 466 → 74 |
| page 85 `contacto` | `dfiFeatured` | — | `a:1:{i:0;s:0:"";}` | page 466 |
| opción Woo | `woocommerce_price_display_suffix` | vacío/ausente | `(GST not included / GST no incluido)` | options A |

Código: `web/app/themes/napt-child/front-page.php` (D-84). Rebuild de imagen (`./scripts/env-progressive.sh up --build`) OK.

Scripts de paridad: `scripts/lib/parity-targets.mjs`, `scripts/text-parity.mjs`, `scripts/visual-parity.mjs` (expectativas `contact-*`, `defect: true` condicional por marcador corregido, severidad bloqueante en Contact si falta `.contact-parallax`, bloqueo/slider revisado, V-18 en Blog EN, causa checkout actualizada, comillas «» de Home ES aprobadas, ternario muerto de `visual-parity.mjs` corregido).

## Mediciones (A vs C)

### Contact — banda `.contact-parallax` y `main`

| Viewport | Banda A | Banda C | Δalto `main` antes (EN) | Δalto `main` ahora (EN/ES) |
|---|---:|---:|---:|---:|
| 1440 | 810 px | 810 px | −772 px | **−14 px** |
| 1024 | 810 px | 810 px | −794 px | **−14 px** |
| 768 | 922 px | 922 px | −801 px | **−14 px** |
| 390 | 760 px | 760 px | −847 px | **−14 px** |

H1/H2: EN `contact us` / `I'd love to be able to help you`; ES `contáctanos` / `Me encantaría poder ayudarte`. El Δ −14 px constante restante está en la altura del formulario Ninja Forms (3.16.2 vs 3.4.13, V-15/D-27 diferido), no en la banda.

### Home EN — `.block-medium-2 .top`

| Viewport | `<p>` | `strong` display | `text-transform` | peso/tamaño | Líneas A / C |
|---|---|---|---:|---|---|
| 1440 | Sí / Sí | inline | uppercase | 900 / 15 px | 4 / 4 |
| 1024 | Sí / Sí | inline | uppercase | 900 / 15 px | 5 / 5 |
| 768 | Sí / Sí | inline | uppercase | 900 / 15 px | 7 / 7 |
| 390 | Sí / Sí | inline | uppercase | 900 / 15 px | 4 / 4 |

### GST en precios

- Producto EN/ES: A 5 ocurrencias de `(GST not included / GST no incluido)` · C 5 (antes 0).
- Listado de categoría `product-category/personal-training`: A 6 · C 6 (antes 0).
- `/shop/`: A y C solo H1 `Shop`, sin precios (0/0).
- Carrito/checkout: los totales de A tampoco llevan sufijo (0 en totales); C coincide. En A el sufijo aparece en los cross-sells del carrito (3); C no muestra cross-sells porque el producto 13 no tiene `_crosssell_ids` (dato de productos fuera de T3; se reporta como observación).

## Evidencia regenerada

- `napt-progressive/content/qa/text-parity/report.md` y `manifest.json` (2026-12-14T16:16:18Z).
  - Antes: 36 iguales · 56 difieren · clasificación `esperada + defecto` 12, `esperada` 32, `sin diferencia de contenido` 36, `revisar` 12.
  - Ahora: **41 iguales · 51 difieren** · `esperada` 51, `sin diferencia de contenido` 41, **`revisar` 0, `esperada + defecto` 0**; 4 no comparables (`/es/tienda/`).
- `napt-progressive/content/qa/visual-third-pass/deviations.md` y `manifest.json` (2026-12-14T16:25:42Z).
  - Antes: 48 `none` · 1 `low` · 35 `medium` · 8 `high` · 0 `critical`; clasificación 48 sin desviación, 36 esperada, 8 defecto, 4 no comparable.
  - Ahora: **49 `none` · 0 `low` · 43 `medium` · 0 `high` · 0 `critical`**; clasificación **49 sin desviación, 43 esperada, 0 defecto, 4 no comparable**. Contact EN/ES: `medium`/`esperada` (Δmain −14 px V-15), 0 críticos/defectos.
