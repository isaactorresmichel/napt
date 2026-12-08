# ADR-003 — Multilenguaje con Polylang Pro

- **Estado:** aceptado
- **Fecha:** 2026-12-08

## Contexto

El legacy usa Polylang 2.5.4 con EN por defecto (`hide_default`) y ES en `/es/`, con slugs traducidos y menús por idioma. El sitio nuevo usa Elementor Pro y diseño 1:1.

## Decisión

- **Polylang Pro 3.9.2**.
- **Polylang for WooCommerce 2.3**.
- **Connect Polylang for Elementor 2.6.0**.
- **No instalar Polylang free** en paralelo: Polylang Pro incluye el core.
- EN por defecto, oculto; ES en `/es/`.
- Slugs actuales traducidos.
- Menús y widgets por idioma.

## Alternativas

1. **TranslatePress**: traducción visual; free limitado a un idioma extra. Se descartó por continuidad y control de slugs.
2. **WPML**: completo pero más pesado y de pago; se descartó.
3. **Sitios separados**: duplica mantenimiento.

## Consecuencias

**Positivas:**

- Continuidad con el legacy.
- Traducción de páginas Elementor con el connector.
- Productos traducidos con Polylang for WooCommerce.
- Sin dependencia del Theme Builder.

**Negativas:**

- Polylang for WooCommerce es un add-on de pago (GPL Club).
- Traducir plantillas del Theme Builder requeriría Pro, pero no usamos Theme Builder.
- Hay que validar el connector con Elementor Pro 4.4.2.

## Pendientes

- Validar el switcher en el header del tema hijo.
- Confirmar la traducción de productos y checkout.
