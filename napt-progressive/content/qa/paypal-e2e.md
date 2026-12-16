# PayPal sandbox E2E — C-07-08 / C-07-09 / C-10-04

- **Fecha:** 2026-12-14
- **Estado:** **completado EN y ES** — pedidos conservados.
- **Buyer:** credenciales leídas de `.env.paypal-buyer`; nunca impresas ni copiadas a logs.
- **Alcance del criterio (D-48):** compra sandbox EN y ES y conservar pedidos; el email automático **no** forma parte del criterio.

## Resultado

| Flujo | Pedido | Estado | Gateway | Total / Tax | Modalidad | `order-received` |
|---|---:|---|---|---|---|---:|
| EN (`/checkout/`) | **159** | `wc-processing` | `ppcp-gateway` | USD 399.00 / 19.00 | `sandbox` | 200 |
| ES (`/es/caja/`) | **160** | `wc-processing` | `ppcp-gateway` | USD 399.00 / 19.00 | `sandbox` | 200 |

## Pasos

1. Producto 10 (EN) / 27 (ES) → carrito.
2. Checkout EN `/checkout/` y ES `/es/caja/` → 200; campos CA/AB; términos marcados; PayPal (`ppcp-gateway`) seleccionado.
3. Place order → redirección a `www.sandbox.paypal.com/checkoutnow`.
4. Login buyer sandbox → revisión → **Complete Purchase**.
5. Retorno a `/checkout/order-received/159/` (EN) y `/es/caja/order-received/160/` (ES) → 200, “Thank you” / pedido recibido.

## Verificación en BD (WP-CLI)

- `wp_wc_orders`: pedidos 159 y 160 con `status=wc-processing`, `type=shop_order`, `currency=USD`, `total_amount=399.00000000`, `tax_amount=19.00000000`, `payment_method=ppcp-gateway`.
- `wp_wc_orders_meta`: `_ppcp_paypal_payment_mode=sandbox`, `_ppcp_paypal_intent=CAPTURE`, `_ppcp_paypal_payment_source=paypal`.
- `wp_wc_order_operational_data`: `created_via=checkout` para ambos.
- `wp_posts` con `post_type='shop_order'`: **0** (HPOS).
- Pedidos **conservados** (sin cleanup).

## Notas

- Email automático fuera del criterio (sin SMTP local; Mailpit 0 mensajes).
- Sin credenciales, tokens, cookies, order key ni datos de pagador en la evidencia.
- Sin cambios en A; sin commit/push.
