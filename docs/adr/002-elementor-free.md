# ADR-002 — Elementor Free y sus mitigaciones

- **Estado:** aceptado
- **Fecha:** 2026-12-08
- **Decisores:** cliente + equipo de desarrollo

## Contexto

El cliente quiere usar **Elementor en su versión gratuita** para reconstruir las páginas. El sitio legacy no usa WPBakery en la BD; el contenido es HTML de Gutenberg y sliders de LayerSlider/MasterSlider. Elementor Free cubre el editor visual y los widgets básicos, pero no incluye funcionalidades que el sitio necesita.

## Decisión

Usar **Elementor Free** con estas mitigaciones:

| Necesidad | Solución |
|---|---|
| Header/footer | Tema hijo de Hello Elementor (PHP/CSS) o plugin gratuito “Elementor Header & Footer Builder” |
| Formularios | Fluent Forms Free (recomendado) u otra alternativa gratuita |
| WooCommerce | Plantillas por defecto de WooCommerce + CSS del tema hijo |
| Sliders | Image Carousel de Elementor Free o carrusel propio |
| CSS por widget | CSS global en el tema hijo |
| Contenido dinámico | No se usa; el sitio es estático |
| Traducción de plantillas | No se usa Theme Builder; se traducen páginas con Polylang |

## Alternativas consideradas

1. **Elementor Pro** (Theme Builder, Forms, WooCommerce Builder, Popups).
   - Mejor experiencia, pero costo anual y el cliente pidió Free.
2. **Gutenberg + block theme**.
   - Mejor performance, pero no es lo que pidió el cliente.
3. **Otro page builder free** (Bricks, Beaver Builder Lite).
   - Cambia el ecosistema y la curva de aprendizaje.

## Consecuencias

**Positivas:**

- Sin costo de licencia.
- El cliente puede editar páginas visualmente.
- El tema hijo cubre header/footer y estilos globales.

**Negativas:**

- Formularios y WooCommerce requieren plugins adicionales.
- No hay popups ni CSS por widget.
- El header/footer no se edita visualmente salvo que se use el plugin gratuito.
- Migrar a Pro después implicaría rehacer algunas plantillas.

## Reglas

- No instalar addons de pago no aprobados.
- No usar Theme Builder (no disponible).
- Mantener el número de plugins al mínimo.
- Documentar cualquier limitación que afecte el diseño.
