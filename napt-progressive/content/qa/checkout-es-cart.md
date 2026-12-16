# QA efímera — `/es/caja/` con carrito

- **Fecha:** 2026-12-13
- **Estado:** **validado con carrito**
- **Resultado:** `/es/caja/` responde **200** con carrito (no 302), formulario completo y términos. **No se puede completar la compra** porque no hay métodos de pago disponibles.
- **Sin pedidos, sin PII, sin configuración de pasarelas.**

## Flujo

| Paso | URL | Status |
|---|---|---|
| Producto | `/es/product/una-persona/` | 200; producto 27 “Una persona”, USD 380, instock, purchasable |
| Añadir al carrito | `?add-to-cart=27` con cookie jar | 200 |
| Carrito ES | `/es/carrito-de-compras/` | **200**; `woocommerce-cart-form`, “Una persona”, 380 |
| Checkout ES sin carrito | `/es/caja/` | 302 → `/es/carrito-de-compras/` |
| Checkout ES con carrito | `/es/caja/` | **200**; `woocommerce-checkout`, H1 “Caja” |
| Checkout tras limpieza | `/es/caja/` | 302 → `/es/carrito-de-compras/` |

## Campos y país

- Presentes: `billing_first_name`, `billing_last_name`, `billing_country`, `billing_state`, `billing_address_1`, `billing_city`, `billing_postcode`, `billing_email`, `billing_phone`.
- País seleccionado: **Canadá (CA)**.
- Provincia seleccionada: **Alberta (AB)**.
- Coincide con `woocommerce_default_country=CA:AB`.

## Términos

- Checkbox presente: `name="terms" id="terms"`.
- Texto: “He leído y estoy de acuerdo con los términos y condiciones”.
- Página de términos: ID 82, contenido **0 caracteres**.
- **D-05 sigue abierto**: hay checkbox, pero no hay texto legal en la página.

## Pago

- Métodos disponibles: **0**.
- Aviso mostrado: “Lo siento, parece que no hay métodos de pago disponibles…”.
- El botón “Realizar el pedido” existe, pero no se envió POST de checkout.
- PayPal/COD no configurados. No se creó pedido.

## Pedidos y limpieza

- `wp_wc_orders`: **0** antes y después.
- `wp_posts` con `post_type='shop_order'`: **0**.
- Sesión QA borrada; cookie temporal eliminada.
- Sesiones finales: **21** (preexistentes, sin la QA).
- Carrito vacío tras limpieza; `/es/caja/` vuelve a 302.

## Evidencia y estado

- Sin fatales en `/es/caja/` ni `/es/carrito-de-compras/`.
- A/B sin cambios; no se tocó tema, HTML, nginx, compose ni plugins.
- No se crearon pedidos, usuarios ni PII.

**Conclusión:** `/es/caja/` queda **validado con carrito** (200, campos, país, términos). El cierre de compra sigue bloqueado por ausencia de método de pago; D-05 sigue abierto por la página de términos vacía.
