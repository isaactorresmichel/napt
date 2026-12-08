# ADR-005 — Tema hijo vs Elementor Theme Builder

- **Estado:** aceptado
- **Fecha:** 2026-12-08

## Contexto

El sitio requiere **diseño 1:1**. Hay que decidir dónde viven header, footer, blog, videos y plantillas WooCommerce: en un **tema hijo** o en **Elementor Pro Theme Builder**.

## Decisión

Usar **tema hijo** (`hello-elementor-napt`) para:

- Header y footer.
- Estilos globales (SCSS portado del legacy).
- Plantillas de blog, videos y WooCommerce.
- Assets globales.

Elementor Pro se usa solo para el **contenido de las páginas** y los formularios.

## Comparación

| Dimensión | Tema hijo | Theme Builder |
|---|---|---|
| Fidelidad 1:1 | Alta: reutiliza SCSS/markup legacy | Media: hay que reconstruir con widgets/CSS |
| Edición por clienta | Páginas sí; header/footer no | Todo editable, con riesgo de romper |
| Versionado | Excelente (git) | Regular (plantillas en BD) |
| Polylang | Simple (PHP + menús) | Complejo (traducir plantillas y condiciones) |
| Performance | Mejor | Más DOM/CSS de Elementor |
| WooCommerce | Plantillas portadas | Woo Builder, 1:1 más difícil |
| Dependencia de Elementor Pro | Media | Alta |
| Complejidad inicial | Mayor | Menor/mid |

## Consecuencias

**Positivas:**

- 1:1 más alcanzable.
- Header/footer/plantillas versionados.
- Menos dependencia de Elementor.
- Polylang más simple.

**Negativas:**

- La clienta no edita visualmente header/footer/plantillas.
- Hay que portar SCSS y plantillas.
- Las plantillas Woo requieren seguimiento en updates.

## Reglas

- No usar Theme Builder para header/footer.
- Si la clienta necesita editar una zona global, evaluar un módulo específico con aprobación.
- Cualquier cambio visual requiere comparación 1:1.
