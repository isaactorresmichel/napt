# ADR-004 — WooCommerce y datos de la tienda

- **Estado:** aceptado
- **Fecha:** 2026-12-08

## Contexto

El legacy tiene WooCommerce 3.6.4 con 33 productos, 72 pedidos históricos y PayPal. El cliente confirmó que la tienda continúa.

## Decisión

- Mantener **WooCommerce** actualizado.
- Migrar **los 33 productos** (EN/ES) con precios, moneda y stock actuales.
- **Archivar los pedidos** en A; no se migran a B.
- **Archivar las cuentas de clientes**; B solo crea cuentas de staff.
- Mantener la configuración:
  - Moneda **USD**.
  - País base **Canadá (AB)**.
  - Precios **sin impuesto incluido**.
  - **GST 5%**.
  - Guest checkout y registro en checkout.
- Usar **WooCommerce PayPal Payments** (oficial) en lugar del PPEC obsoleto.
- Facturas con **PDF Invoices & Packing Slips Professional** si se necesitan.
- Actualizaciones de contenido posteriores al lanzamiento.

## Alternativas

1. Archivar la tienda y dejar solo servicios informativos.
2. Híbrido: solo productos activos.
3. Mantener PPEC (descartado por obsoleto).

## Consecuencias

**Positivas:**

- Conserva el negocio y el catálogo.
- Historial de pedidos archivado y consultable en A.
- Configuración fiscal y de moneda consistente.

**Negativas:**

- Más complejidad y pruebas (checkout, pagos, impuestos).
- Sin historial de pedidos en B.
- Los clientes deberán registrarse de nuevo si compran.

## Reglas

- No migrar pedidos ni clientes.
- No migrar el PPEC.
- Probar PayPal en sandbox antes de producción.
- Mantener precios actuales; cambios de contenido después.
