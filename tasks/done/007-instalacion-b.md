# T-007 — Instalación de WordPress + Elementor Pro en B

- **Estado:** ✅ done (2026-12-11; instalación verificada: plugins, temas, LayerSlider y correo en Mailpit)
- **Prioridad:** alta
- **Depende de:** T-006
- **Documentos:** [`docs/08-entorno-b-next.md`](../../docs/08-entorno-b-next.md)

## Contexto

Con el scaffolding de B listo, instalar WordPress, el tema, Elementor Pro y los plugins acordados, sin contenido real.

## Pasos

1. Build y arranque:
   ```bash
   make build
   make up
   ```
2. Instalar WordPress con WP-CLI.
3. Activar tema:
   - `hello-elementor-napt` (hijo de Hello Elementor).
4. Activar plugins:
   - Elementor + Elementor Pro
   - LayerSlider (folder `LayerSlider`)
   - Polylang Pro + Polylang for WooCommerce (NO Polylang free)
   - Connect Polylang for Elementor
   - WooCommerce + WooCommerce PayPal Payments
   - PDF Invoices free + Professional
   - Rank Math free + PRO
   - WP Mail SMTP Pro
   - Wordfence
   - WP Rocket
   - UpdraftPlus
   - Complianz
   - Converter for Media
5. Configurar permalinks, zona horaria e idioma.
6. Configurar Polylang EN/ES.
7. Configurar Elementor (kit, contenedores).
8. Configurar WooCommerce (USD, Canadá, GST 5%).
9. Configurar Complianz.
10. Probar formulario con Mailpit.
11. Extraer `composer.lock` y versionarlo (T-017).

## Criterios de aceptación

- [x] WordPress instalado y admin accesible.
- [x] Tema hijo activo.
- [x] Elementor Pro operativo (editor y preview 200).
- [x] LayerSlider operativo: activo, versión 9.0.2 (2026-12-11).
- [x] Polylang EN/ES operativo (páginas base enlazadas por ID).
- [x] WooCommerce configurado (USD, CA/AB, GST 5%, páginas EN/ES); PayPal sandbox sigue en pendientes.
- [x] Correo de prueba llega a Mailpit: `wp_mail` devuelve `true` y el mensaje aparece en Mailpit (ID `5KmDPdRtxZU4zqLyA5cp6E`, 2026-12-11).
- [x] `wp plugin list` sin errores (como `www-data`).
- [x] `wp theme list` revisado: `hello-elementor-napt` active 0.1.0, `hello-elementor` parent 3.5.2.
- [ ] `composer.lock` versionado → **alcance de T-017**.

## Evidencia

[`docs/08`](../../docs/08-entorno-b-next.md): WordPress 7.1.5, tema hijo, Elementor
Pro (preview EN/ES 200), Polylang con parejas EN/ES, WooCommerce con las cuatro
páginas base y `/home/`, `/es/inicio/`, `/shop/`, `/es/tienda/`, `/cart/`,
`/my-cuenta/` respondiendo 200.

Verificación final (2026-12-11), ejecutada como `www-data`:

```bash
docker compose exec -u www-data php-fpm wp plugin list --status=active --fields=name,status
docker compose exec -u www-data php-fpm wp theme list --fields=name,status,version
docker compose exec -u www-data php-fpm wp plugin get LayerSlider --field=version
```

- **Plugins activos (18):** `complianz-gdpr`, `connect-polylang-elementor`,
  `webp-converter-for-media`, `elementor`, `elementor-pro`, `LayerSlider`,
  `woocommerce-pdf-invoices-packing-slips`, `woocommerce-pdf-ips-pro`,
  `polylang-wc`, `polylang-pro`, `seo-by-rank-math`, `seo-by-rank-math-pro`,
  `updraftplus`, `woocommerce`, `woocommerce-paypal-payments`,
  `wp-mail-smtp-pro`, `wp-rocket`. Sin Polylang free ni Fluent Forms.
- **Temas:** `hello-elementor-napt` active 0.1.0; `hello-elementor` parent 3.5.2.
- **LayerSlider:** `active`, versión 9.0.2.
- **Correo:** WP Mail SMTP Pro con mailer `smtp` → `mailpit:1025`;
  `wp_mail( "qa-t007@example.com", "T-007 verificación wp_mail → Mailpit", … )`
  devuelve `true`.

| Campo | Valor |
|---|---|
| ID Mailpit | `5KmDPdRtxZU4zqLyA5cp6E` |
| Asunto | `T-007 verificación wp_mail → Mailpit` |
| Fecha | 2026-12-12T00:26:18Z (2026-12-11 18:26 local) |
| Consulta | `curl -s http://localhost:8025/api/v1/messages` |

No se creó contenido ni página nueva en B para esta verificación.
