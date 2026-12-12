# T-015 — Descargar y verificar plugins premium/free

- **Estado:** ✅ done
- **Prioridad:** alta
- **Depende de:** T-005
- **Documentos:** [`docs/anexos/plugins-descargados.md`](../../docs/anexos/plugins-descargados.md)

## Contexto

El cliente tiene cuenta de GPL Plugins Club y pidió descargar los plugins necesarios.

## Entregables

### Premium (GPL Club, 10)

Elementor Pro 4.4.2, LayerSlider 9.0.2, Polylang Pro 3.9.2, Polylang for WooCommerce 2.3, Rank Math SEO PRO 3.0.126, UpdraftPlus 2.26.16.26, PDF Invoices Professional 2.29.0, Wordfence 9.2.0, WP Mail SMTP Pro 4.10.4, WP Rocket 3.24.3.

### Free (WP.org, 10)

Elementor 4.4.3, Rank Math 1.0.284, PDF Invoices 6.0.1, WooCommerce 11.3.1, WooCommerce PayPal Payments 4.2.3, Hello Elementor 3.5.2, Connect Polylang 2.6.0, Complianz 7.5.9, Converter for Media 6.7.5, Query Monitor 4.1.2.

## Verificación

- [x] Todos los ZIPs pasan `unzip -t`.
- [x] Versiones y hashes documentados.
- [x] `plugins/` en `.gitignore`.
- [x] Polylang free no se instalará.
- [x] Wordfence license key pendiente.
- [x] Dependencias de base identificadas (Elementor free, Rank Math free, PDF Invoices free).

## Evidencia

`docs/anexos/plugins-descargados.md`.
