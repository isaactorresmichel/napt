# ADR-002 — Elementor Pro + tema hijo

- **Estado:** aceptado
- **Fecha:** 2026-12-08
- **Decisores:** cliente + equipo de desarrollo

## Contexto

El cliente aprobó usar **Elementor Pro**. El sitio legacy no usa WPBakery en la BD; el contenido es HTML de Gutenberg y sliders de LayerSlider. Se requiere **diseño 1:1**.

## Decisión

- Usar **Elementor Pro** para el contenido de las páginas y los formularios.
- Usar un **tema hijo de Hello Elementor** para header, footer, estilos globales, blog, videos y plantillas WooCommerce.
- **No** usar Elementor Theme Builder para header/footer/plantillas globales.
- Conservar **LayerSlider 9.0.2** para los héroes.
- Usar **Elementor Pro Form** para los 2 formularios de contacto.

## Motivos

- El tema hijo permite reutilizar el SCSS y el markup del legacy, maximizando el 1:1.
- Menos dependencia de Elementor para el layout global.
- Mejor performance y versionado en git.
- Polylang más simple: no hay que traducir plantillas del Theme Builder.
- Elementor Pro cubre el contenido editable por la clienta.

## Alternativas consideradas

1. **Elementor Free + plugins gratuitos**: no tiene Forms/Theme Builder; se descartó al aprobar Pro.
2. **Elementor Theme Builder para header/footer**: más editable, pero menos 1:1, más complejo con Polylang y más difícil de versionar.
3. **Rediseño completo**: descartado; el requisito es 1:1.

## Consecuencias

**Positivas:**

- 1:1 más alcanzable.
- Header/footer y plantillas en git.
- Menos CSS/DOM de Elementor en zonas globales.

**Negativas:**

- La clienta no edita visualmente header/footer/plantillas; requiere development.
- Hay que portar SCSS y plantillas del legacy.
- Las plantillas WooCommerce requieren seguimiento en updates.

## Reglas

- No usar Theme Builder para header/footer.
- No instalar Fluent Forms.
- No rediseñar; cualquier cambio visual requiere aprobación.
