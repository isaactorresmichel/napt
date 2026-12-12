# T-019 — Validación de pago con PayPal sandbox

- **Estado:** ⏳ pending
- **Prioridad:** alta
- **Depende de:** T-011 (tienda y 33 productos)
- **Dependencias:** credenciales de PayPal sandbox (pendientes)
- **Documentos:** [`T-011`](../done/011-migracion-ola-3-tienda.md), [`docs/04-seguridad-hallazgos.md`](../../docs/04-seguridad-hallazgos.md), [`docs/10-staging-y-despliegue.md`](../../docs/10-staging-y-despliegue.md), [`docs/anexos/secretos-y-rotacion.md`](../../docs/anexos/secretos-y-rotacion.md), [`docs/qa/evidencia/README.md`](../../docs/qa/evidencia/README.md)

## Contexto

El AC de checkout de prueba con PayPal salió de T-011: sin credenciales de
sandbox esa tarea quedaba bloqueada y arrastraba la ola 3 completa. Se valida el
pago en una tarea aparte, con la tienda y los productos ya construidos.

## Alcance

- Un pedido de **extremo a extremo** en B (`http://napt-next.localhost:8090`)
  pagado con el gateway **WooCommerce PayPal Payments** en modo **sandbox**.
- **Sin cargos live**: ni cuentas ni credenciales de producción; 0 transacciones
  en el panel live.
- No se migran pedidos de A ni se crean pedidos masivos: solo el pedido de prueba.

## Pasos

1. Recibir las credenciales de **PayPal sandbox** (client ID/secret de una app
   sandbox) por el canal acordado; guardarlas en el gestor del equipo y en el
   entorno local **sin versionarlas** (`.env`/BD, nunca Git).
2. Configurar PayPal Payments con `sandbox_on = true` y verificar que el checkout
   ofrece el gateway.
3. Añadir al carrito un producto real de B y completar el checkout pagando con
   una cuenta de comprador **sandbox**.
4. Confirmar el pedido en WooCommerce (`wp wc order list`) y la transacción en el
   panel de PayPal sandbox (estado completado, importe y moneda correctos).
5. Capturar la evidencia: pedido en el admin y transacción en el panel sandbox,
   **sin credenciales ni PII** (usar datos de prueba `qa@example.test`).
6. Registrar en la evidencia el ID del pedido, el gateway y el estado; anonimizar
   cualquier dato personal del comprador de prueba.

## Criterios de aceptación

### 1. Pedido registrado con ID y gateway

```bash
cd napt-next && make wp ARGS="wc shop_order list --user=admin --fields=id,status,payment_method,payment_method_title,total --format=table"
```

→ **≥ 1 pedido** con `payment_method` = gateway PayPal (`ppcp-gateway`) y estado
coherente con un pago completado; el ID queda registrado en la evidencia.

- [ ] ≥ 1 pedido listado, con ID, gateway y estado registrados.
- [ ] Importe y moneda coinciden con el carrito (USD).

### 2. 0 pedidos live

```bash
cd napt-next && make wp ARGS="option get woocommerce-ppcp-settings --format=json" | jq '{sandbox_on, client_id_set: (.client_id|length>0)}'
```

→ `sandbox_on` en `true`/`1`; **ninguna** transacción del pedido de prueba
aparece en el panel **live** de PayPal (0 cargos reales, 0 pedidos live).

- [ ] `sandbox_on` activo.
- [ ] 0 cargos live.

### 3. Captura del panel sandbox sin credenciales

- Captura de la transacción completada en el panel de PayPal sandbox y del pedido
  en el admin de B, guardadas en
  `docs/qa/evidencia/T-019/<YYYY-MM-DD>-local-paypal-sandbox/`.
- Se versionan solo `report.md` y `manifest.json`; las capturas quedan fuera de
  Git (ver [`docs/qa/evidencia/README.md`](../../docs/qa/evidencia/README.md)) y no
  muestran credenciales, tokens ni PII.

- [ ] Captura del panel sandbox sin credenciales ni PII.
- [ ] `report.md` con ID de pedido, gateway, estado y resultado.

## Evidencia

(pendiente)

Ruta: `docs/qa/evidencia/T-019/<YYYY-MM-DD>-local-paypal-sandbox/`.
