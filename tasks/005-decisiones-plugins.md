# T-005 — Decisiones de plugins para B

- **Estado:** ⏸ blocked (espera al cliente)
- **Prioridad:** alta
- **Depende de:** —
- **Documentos:** [`docs/anexos/matriz-plugins.md`](../docs/anexos/matriz-plugins.md), [`docs/adr/`](../docs/adr/)

## Contexto

Antes de crear B hay que cerrar el stack de plugins. Las decisiones afectan el `composer.json`, la base de datos y el esfuerzo de migración.

## Decisiones requeridas

| # | Pregunta | Opciones | Recomendación |
|---|---|---|---|
| 1 | ¿Continúa la tienda? | Sí / No / Híbrido | Depende del negocio; ver ADR-004 |
| 2 | ¿WooCommerce actualizado o archivo? | WooCommerce + PayPal Payments / sin tienda | Si hay ventas, WooCommerce |
| 3 | ¿Formularios? | Fluent Forms / CF7 / WPForms Lite | Fluent Forms |
| 4 | ¿Multilenguaje? | Polylang + connector / TranslatePress / WPML | Polylang |
| 5 | ¿Header/footer? | Tema hijo / Elementor Header & Footer Builder | Tema hijo |
| 6 | ¿Seguridad? | Wordfence / Sucuri / otro | Uno solo |
| 7 | ¿SEO? | Rank Math / Yoast | Rank Math |
| 8 | ¿SMTP? | WP Mail SMTP / Easy WP SMTP | WP Mail SMTP |
| 9 | ¿Facturas PDF? | Sí / No | Solo si la tienda continúa |
| 10 | ¿Blog? | Mantener / archivar | Mantener (2 posts) |

## Criterios de aceptación

- [ ] Cada decisión registrada en un ADR o en la matriz de plugins.
- [ ] `composer.json` preliminar definido.
- [ ] Lista de plugins descartados confirmada.
- [ ] Costos de licencias (si hay) aprobados.

## Evidencia

(pendiente)
