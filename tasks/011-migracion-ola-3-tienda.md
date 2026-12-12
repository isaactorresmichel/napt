# T-011 — Migración ola 3: tienda y 33 productos

- **Estado:** ⏳ pending
- **Prioridad:** media
- **Depende de:** T-007
- **Documentos:** [`docs/06-plan-migracion-elementor.md`](../docs/06-plan-migracion-elementor.md), [`docs/03-base-de-datos.md`](../docs/03-base-de-datos.md), [`docs/09-mapa-urls-y-redirects.md`](../docs/09-mapa-urls-y-redirects.md)

## Contexto

Ola 3 del plan de migración: tienda. Alcance: 33 productos con sus slugs EN/ES,
más Services EN/ES diferido desde la Ola 2 (ver notas de alcance).

## Alcance

- **33 productos** EN/ES con precios actuales; sin pedidos históricos.
- Shop, producto, carrito, checkout y mi cuenta.
- Plantillas Woo del tema hijo para 1:1.
- **Services EN/ES** (`/services/`, `/es/servicios/`) con la plantilla de archivo
  Woo, no con contenido estático; criterios en las notas de alcance de abajo.
- Criterios de aceptación del resto de la ola: **por definir** aquí.

## Notas de alcance

### Services EN/ES — diferido desde la Ola 2

En B son los placeholders **26** (`/services/`) y **27** (`/es/servicios/`); en
A son las páginas **30** y **475**.

En A `/services/` **no es una landing**: es la **página de tienda de
WooCommerce** (`woocommerce_shop_page_id = 30`) servida con el **archivo de
categorías de producto**, y `/es/servicios/` (475) está **vacía** (solo el H1).
La estructura (4 filas alternadas imagen/texto, badge PayPal, sidebar con menú,
categorías y carrito) está en `docs/06` §“Ola 3 — Tienda”. Sin categorías ni
productos en B no hay 1:1 posible ni enlaces válidos; por decisión del
arquitecto (2026-12-08) no se construye con contenido estático. Los
placeholders 26/27 se mantienen sin editar para no dejar enlaces de menú rotos.

**Criterios para retomarlo:**

1. Categorías de producto EN/ES creadas en B con descripción e imágenes.
2. Plantilla de archivo Woo del tema hijo en paridad 1:1 (filas alternadas +
   sidebar) con datos reales.
3. Resuelto el mapeo `/services/` vs `/shop/` (ver
   [`docs/09`](../docs/09-mapa-urls-y-redirects.md)).
4. QA 1:1 en 1440/1024/768/390/360 y verificación de enlaces.

## Criterios de aceptación

- [ ] Alcance por definir.

## Evidencia

(pendiente)
