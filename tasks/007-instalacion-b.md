# T-007 — Instalación de WordPress + Elementor Pro en B

- **Estado:** 🚧 in_progress (instalación y configuración verificadas; faltan LayerSlider activo, formulario a Mailpit y `wp theme list`)
- **Prioridad:** alta
- **Depende de:** T-006
- **Documentos:** [`docs/08-entorno-b-next.md`](../docs/08-entorno-b-next.md)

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
- [ ] LayerSlider operativo: activación documentada, **sin evidencia de que esté activo**.
- [x] Polylang EN/ES operativo (páginas base enlazadas por ID).
- [x] WooCommerce configurado (USD, CA/AB, GST 5%, páginas EN/ES); PayPal sandbox sigue en pendientes.
- [ ] Formulario de prueba envía correo a Mailpit: **sin evidencia**.
- [x] `wp plugin list` sin errores (como `www-data`).
- [ ] `wp theme list` revisado: **sin evidencia**.
- [ ] `composer.lock` versionado → **alcance de T-017**.

## Evidencia

[`docs/08`](../docs/08-entorno-b-next.md): WordPress 7.1.5, tema hijo, Elementor
Pro (preview EN/ES 200), Polylang con parejas EN/ES, WooCommerce con las cuatro
páginas base y `/home/`, `/es/inicio/`, `/shop/`, `/es/tienda/`, `/cart/`,
`/my-cuenta/` respondiendo 200. Pendientes de esta tarea: LayerSlider activo,
formulario a Mailpit y `wp theme list`.
