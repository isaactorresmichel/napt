# Checkout smoke local — C-07-08

- **Fecha:** 2026-12-13
- **Estado:** **En curso** — smoke parcial; falta pasarela para checkout real.
- **Avance C-07-08:** **60%**
- **Entorno:** `http://napt-progressive.localhost:8100`, WooCommerce 11.3.1, HPOS activo, Mailpit local.

## Resultado corto

Se validaron cart, checkout con carrito, my-account, ficha de producto, creación de pedido local en HPOS, order-received y email a Mailpit. **No se pudo completar el checkout real** porque no hay pasarela de pago disponible: el checkout muestra “no available payment methods”.

## Carrito y páginas

Se añadió el producto existente **10 “One on One”** (USD 380, virtual, instock) con cookie jar y `?add-to-cart=10`. No se creó ni modificó ningún producto.

| URL | Con carrito | Sin carrito (tras limpieza) |
|---|---|---|
| `/product/personal-training-one-on-one-10-sessions/` | 200, botón de compra | — |
| `/cart/` | 200, `woocommerce-cart-form`, “One on One”, 380 | 200, carrito vacío |
| `/checkout/` | **200**, `woocommerce-checkout`, producto, aviso de pago | **302 → `/cart/`** |
| `/my-account/` | 200 | 200 |

- `/checkout/` dejó de ser 302 al haber carrito: **200**.
- El checkout no tiene pasarela: “Sorry, it seems that there are no available payment methods…”. No se envió POST de checkout ni se inventó gateway.

## Pedido de prueba y HPOS

Se creó un pedido local por WP-CLI, sin pasarela y sin cargo:

- **ID:** 137
- **Estado:** `pending` (`wc-pending`)
- **Tipo:** `shop_order`
- **Total:** USD 399.00
- **Datos:** ficticios (`QA Smoke`, `qa-smoke@example.test`); sin PII real.
- **HPOS:** fila en `wp_wc_orders` (`id=137`, `status=wc-pending`, `type=shop_order`, `currency=USD`).
- **Pedidos legacy:** `wp_posts` con `post_type='shop_order'` = **0** antes y después.
- **Order-received:** `/checkout/order-received/137/` → **200**, con “Thank you”, “order has been received”, “Order number” y `137`. No se guarda la order key en este reporte.

## Email / Mailpit

- Mailpit antes: **0** mensajes.
- Trigger: `WC_Email_New_Order`.
- SMTP: hook runtime `phpmailer_init` → `mailpit:1025`; **sin configuración persistente** en archivos/BD.
- Mailpit después: **1** mensaje.
- Asunto: `[Nutrition and Personal Training]: You've got a new order: #137`.
- Destinatario: admin local; reply-to ficticio `qa-smoke@example.test`.
- Mailpit tras limpieza: **0**.

## Limpieza

- Pedido 137 borrado con `wc_get_order(137)->delete(true)`.
- Sesión de carrito QA borrada; cookie temporal eliminada.
- Mensajes de Mailpit borrados.
- No se creó producto de prueba; el producto 10 quedó intacto.
- Conteos finales: `wp_wc_orders=0`, `wp_wc_orders_meta=0`, `wp_wc_order_addresses=0`, `wp_wc_order_stats=0`, `wp_wc_order_product_lookup=0`, `wp_wc_order_tax_lookup=0`, `wp_wc_order_operational_data=0`, `wp_posts shop_order=0`, `wp_comments order notes=0`, `wp_woocommerce_sessions=1` (preexistente), productos publicados=33, Mailpit=0.

## Bloqueo

**No hay pasarela de pago disponible en C.** El pedido se creó por WP-CLI, no por el POST del checkout. Por tanto:

- HPOS, order-received y email quedan validados.
- El flujo real carrito → checkout → pedido → email **no** queda validado end-to-end.
- C-07-08 permanece **En curso** hasta decidir/configurar una pasarela local y ejecutar una compra desde el checkout.

## Evidencia

- `wp wc hpos status`: HPOS enabled yes, compatibility no, unsynced 0.
- `wp db query` de `wp_wc_orders` y `wp_posts` (solo agregados y fila ficticia).
- `curl` con/sin cookie jar y `curl` a order-received.
- Mailpit API (`/api/v1/messages`) antes/después/limpieza.
- `wp eval 'echo "ok";'` sin fatales. A/B sin cambios.
- Sin commit/push, sin PayPal/PDF/plantillas, sin tocar tema/compose/HTML/A/B.
