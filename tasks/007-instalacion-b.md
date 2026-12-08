# T-007 — Instalación de WordPress + Elementor Pro en B

- **Estado:** ⏳ pending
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

- [ ] WordPress instalado y admin accesible.
- [ ] Tema hijo activo.
- [ ] Elementor Pro y LayerSlider operativos.
- [ ] Polylang EN/ES operativo.
- [ ] WooCommerce configurado.
- [ ] Formulario de prueba envía correo.
- [ ] `wp plugin list` y `wp theme list` revisados.
- [ ] `composer.lock` versionado.

## Evidencia

(pendiente)
