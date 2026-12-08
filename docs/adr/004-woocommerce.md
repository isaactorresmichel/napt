# ADR-004 — WooCommerce (decisión pendiente)

- **Estado:** pendiente
- **Fecha:** 2026-12-08

## Contexto

El sitio legacy tiene **WooCommerce 3.6.4** con:

- 33 productos (EN/ES).
- 72 pedidos históricos (~$5,136 USD).
- PayPal Express Checkout (PPEC) y PayPal estándar.
- Moneda USD, país Canadá, impuestos activos.
- Facturas PDF con `woocommerce-pdf-invoices-packing-slips`.

El cliente aún no confirmó si la tienda continúa en el sitio nuevo.

## Opciones

### Opción A — Mantener la tienda

- Instalar WooCommerce última estable.
- Migrar productos (33) y categorías.
- Reemplazar PPEC (obsoleto) por **WooCommerce PayPal Payments**.
- Configurar USD, Canadá, impuestos y envío (servicios, probablemente sin envío).
- No migrar pedidos históricos a B; se archivan en A.
- Evaluar Polylang for WooCommerce (pago) o duplicar productos por idioma.

**Pros:** conserva el negocio y el historial de productos.
**Contras:** más complejidad, plugins, pruebas de pago y mantenimiento.

### Opción B — Archivar la tienda

- No instalar WooCommerce en B.
- Convertir la página de servicios en catálogo informativo con CTA de contacto.
- Redirigir `/shop/`, productos y `/cart/` a `/services/` o `/contact/`.
- Conservar los pedidos históricos solo en A.

**Pros:** sitio más simple, rápido y barato de mantener.
**Contras:** se pierde la compra en línea; habría que gestionar pagos por otro medio.

### Opción C — Híbrido

- Mantener unos pocos productos activos (los 18 con precio) y archivar el resto.
- Usar WooCommerce solo para pagos puntuales.
- Redirigir productos descontinuados.

## Recomendación

Si la clienta sigue vendiendo sesiones/programas, **Opción A** con WooCommerce actualizado y PayPal Payments. Si el volumen es bajo y la mayoría de servicios son por cotización, **Opción C** reduce complejidad.

## Pendiente

- Confirmar con la clienta si la tienda continúa.
- Confirmar método de pago preferido (PayPal, tarjeta, transferencia).
- Confirmar si se necesitan facturas PDF.
