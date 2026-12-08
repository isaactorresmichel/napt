# ADR-007 — Conservar LayerSlider

- **Estado:** aceptado
- **Fecha:** 2026-12-08

## Contexto

El legacy usa LayerSlider 6.1.0 con 2 sliders (EN/ES) en el home. El requisito es diseño **1:1**. Inicialmente se planteó reemplazarlo por Elementor Pro Slides, pero eso dificulta la paridad exacta.

## Decisión

- Conservar **LayerSlider 9.0.2**.
- Exportar los 2 sliders desde A e importarlos en B.
- Si el formato 6.1 → 9.0 no es compatible, reconstruirlos con las mismas imágenes, textos, tiempos y animaciones.
- Insertarlos en Elementor con shortcode/widget.

## Alternativas

1. **Elementor Pro Slides**: más integrado, pero no garantiza 1:1.
2. **Slider Revolution**: otro plugin, no aporta ventaja para el 1:1.
3. **Hero estático**: descartado; cambia el diseño.

## Consecuencias

**Positivas:**

- 1:1 del hero.
- Reutiliza los sliders existentes.
- La clienta mantiene la herramienta que ya conoce.

**Negativas:**

- Un plugin más.
- Dependencia de LayerSlider y sus actualizaciones.
- Hay que validar importación y responsive.

## Reglas

- No añadir MasterSlider ni Nextend.
- Probar los sliders en 4 breakpoints.
- Documentar si la importación falla y se reconstruye.
