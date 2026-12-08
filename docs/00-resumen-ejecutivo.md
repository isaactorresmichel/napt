# 00 — Resumen ejecutivo

**Fecha:** 2026-12-08
**Sitio:** nutritionandpersonaltraining.com
**Alcance:** respaldo completo (código + BD + uploads), configuración Docker, producción, y plan de migración.

---

## Estado actual

| Fase | Estado |
|---|---|
| Auditoría legacy | ✅ Completada |
| Directorio A congelado | ✅ Completado |
| Documentación y backlog | ✅ Actualizado con decisiones finales |
| Plugins premium/free | ✅ Descargados y verificados (20 ZIPs) |
| Compose Docker A/B sin bind mounts | ✅ Creado y validado con `docker compose config`; pendiente build/up |
| Entorno B / instalación WordPress | ⏳ Pendiente |
| Migración de contenido | ⏳ Pendiente |

---

## Números clave

- **WordPress 5.2.1** (EOL 2019), **PHP 7.2.34** (EOL 2020), MariaDB 10.4.18.
- **93 tablas**, 522 opciones, 323 posts, 5,064 postmeta, 437 usermeta.
- **14 usuarios**: 3 staff, 11 clientes.
- **21 páginas** EN/ES, **2 posts**, **9 videos**, **33 productos**.
- **72 pedidos** históricos por **$5,136.20 USD** (2017–2026).
- **29 adjuntos**, todos presentes; **299 archivos** en uploads.
- **Polylang** EN/ES con slugs traducidos.
- **Sin WPBakery**: contenido en HTML de Gutenberg + LayerSlider/MasterSlider.

---

## Decisiones finales

| Tema | Decisión |
|---|---|
| Base | Bedrock + WordPress última estable |
| PHP / BD | PHP 8.4 + MariaDB 11.4 LTS |
| Page builder | **Elementor Pro 4.4.2** |
| Tema | **Hello Elementor + tema hijo** |
| Header/footer/global | **Tema hijo**, no Theme Builder |
| Sliders | **LayerSlider 9.0.2** |
| Formularios | **Elementor Pro Form**; labels ES corregidos |
| Productos | **33**, mismos precios, USD, GST 5%, Canadá (AB) |
| Pedidos | **Archivados** |
| Clientes | **Archivados**; B solo staff |
| Idiomas | **Polylang Pro + Polylang for WooCommerce** |
| SEO | Rank Math SEO Pro |
| SMTP | WP Mail SMTP Pro; Resend probable |
| Seguridad | Wordfence |
| Consentimiento | Complianz free |
| Caché | WP Rocket |
| Backups | UpdraftPlus |
| Facturas | PDF Invoices & Packing Slips Professional |
| Diseño | **1:1 visual** |
| Actualizaciones | Mensuales, GPL Club, staging primero |
| Docker | **Sin bind mounts**; código en imágenes |

---

## Hallazgos críticos del legacy

1. **Backdoor** `/dev/password_reset.php`: permite resetear contraseñas sin autenticación. Confirmado con un usuario inexistente.
2. **`phpinfo()` público** en `/info.php` y `/dev/index.php`.
3. **Stack EOL**: WP 5.2.1, PHP 7.2.34, WooCommerce 3.6.4, etc.
4. **Credenciales live de PayPal** y secreto OAuth en el dump.
5. **`www` sin certificado TLS**.

Acciones en [`04-seguridad-hallazgos.md`](04-seguridad-hallazgos.md).

---

## Enfoque de migración 1:1

- Reutilizar el **SCSS y las plantillas del tema legacy** en un tema hijo de Hello Elementor:
  - header/footer, blog, videos, WooCommerce.
- **Elementor Pro** para el contenido de las páginas y los formularios.
- **LayerSlider** para los héroes.
- **Mismo contenido, imágenes, colores, tipografías y slugs**.
- Baseline visual en 1440/1024/768/390 y comparación pixel a pixel.
- Desviaciones documentadas y aprobadas en [`12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md).

---

## Docker sin bind mounts

- No se monta el código desde el host.
- El código se copia a las imágenes `php-fpm` y `nginx` en build.
- Volúmenes nombrados solo para MariaDB y uploads de B.
- Cambios de código requieren `docker compose build && up -d`.
- Detalle en [`11-docker-sin-bind-mounts.md`](11-docker-sin-bind-mounts.md).

---

## Plugins

- **10 premium** de GPL Club: Elementor Pro, LayerSlider, Polylang Pro, Polylang for WooCommerce, Rank Math Pro, WP Mail SMTP Pro, Wordfence, WP Rocket, UpdraftPlus, PDF Invoices Pro.
- **10 free** de WP.org: Elementor, Rank Math, PDF Invoices free, WooCommerce, WooCommerce PayPal Payments, Hello Elementor, Connect Polylang for Elementor, Complianz, Converter for Media, Query Monitor.
- Manifiesto con versiones y hashes: [`anexos/plugins-descargados.md`](anexos/plugins-descargados.md).

---

## Siguiente paso

1. Validar los compose de A y B.
2. Levantar A, importar el dump y capturar baseline visual.
3. Levantar B, instalar WordPress/Elementor/plugins y crear la Home piloto EN/ES.
4. Comparar 1:1 y documentar desviaciones.
