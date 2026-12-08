# ADR-003 — Multilenguaje con Polylang

- **Estado:** propuesto
- **Fecha:** 2026-12-08

## Contexto

El sitio legacy usa **Polylang 2.5.4** con EN por defecto (`hide_default`) y ES en `/es/`, con slugs traducidos y menús por idioma. El sitio nuevo usará Elementor Free.

## Decisión

Mantener **Polylang Free** + **Connect Polylang for Elementor** (gratuito).

- EN por defecto, oculto en la URL.
- ES en `/es/`.
- Slugs traducidos, conservando los del legacy cuando sea posible.
- Menús y widgets por idioma.
- El connector permite traducir páginas de Elementor y añade un widget de switcher.

## Alternativas consideradas

1. **TranslatePress Free**.
   - Traducción visual; free limitado a un idioma adicional (suficiente para EN/ES), pero el flujo y la estructura son distintos.
2. **WPML**.
   - Muy completo, pero de pago y más pesado.
3. **Sitios separados por idioma**.
   - Duplica mantenimiento.

## Consecuencias

**Positivas:**

- Continuidad con el legacy.
- Free y ampliamente usado.
- El connector gratuito cubre páginas de Elementor.

**Negativas:**

- Traducir plantillas del Theme Builder requeriría Elementor Pro (no se usa).
- Polylang Free no traduce slugs automáticamente; se hace por página.
- Polylang for WooCommerce (productos) es de pago; si la tienda es bilingüe, evaluar si se necesita o si se mantienen productos duplicados por idioma.

## Pendientes

- Confirmar si los productos de WooCommerce deben estar traducidos con Polylang o duplicados.
- Validar el switcher en el header del tema hijo.
