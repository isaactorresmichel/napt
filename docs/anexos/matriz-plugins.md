# Matriz de plugins

## Stack nuevo aprobado (B)

| Necesidad | Plugin | Versión | Fuente |
|---|---|---:|---|
| Page builder | Elementor Pro | 4.4.2 | GPL Club |
| Base Elementor | Elementor | 4.4.3 | WP.org |
| Tema | Hello Elementor | 3.5.2 | WP.org |
| Tema hijo | `hello-elementor-napt` | 0.1.0 | repo |
| Sliders | LayerSlider | 9.0.2 | GPL Club |
| Formularios | Elementor Pro Form | (incluido) | — |
| E-commerce | WooCommerce | 11.3.1 | WP.org |
| Pagos | WooCommerce PayPal Payments | 4.2.3 | WP.org |
| Facturas | PDF Invoices & Packing Slips | 6.0.1 | WP.org |
| Facturas Pro | PDF Invoices & Packing Slips Professional | 2.29.0 | GPL Club |
| Idiomas | Polylang Pro | 3.9.2 | GPL Club |
| Idiomas WC | Polylang for WooCommerce | 2.3 | GPL Club |
| Elementor + Polylang | Connect Polylang for Elementor | 2.6.0 | WP.org |
| SEO | Rank Math SEO | 1.0.284 | WP.org |
| SEO Pro | Rank Math SEO PRO | 3.0.126 | GPL Club |
| SMTP | WP Mail SMTP Pro | 4.10.4 | GPL Club |
| Seguridad | Wordfence | 9.2.0 | GPL Club |
| Consentimiento | Complianz | 7.5.9 | WP.org |
| Caché | WP Rocket | 3.24.3 | GPL Club |
| Backups | UpdraftPlus | 2.26.16.26 | GPL Club |
| Imágenes | Converter for Media | 6.7.5 | WP.org |
| Dev | Query Monitor | 4.1.2 | WP.org |

**No instalar:** Polylang free (Pro incluye core), Fluent Forms, WPBakery, MasterSlider, Nextend, Ninja Forms, WP ERP, Sucuri legacy, los dos limit-login duplicados.

Manifiesto con hashes: [`plugins-descargados.md`](plugins-descargados.md).

---

## Matriz del legacy

### Activos (19 en `active_plugins`)

| Plugin | Versión | Rol en el legacy | Decisión propuesta |
|---|---:|---|---|
| Polylang | 2.5.4 | Multilenguaje EN/ES | **Mantener** (versión actual) |
| Better Admin Bar | 2.3 | Mejoras de admin | Evaluar; probablemente descartar |
| Classic Editor | 1.5 | Editor clásico | Descartar (Gutenberg/Elementor) |
| Dynamic Featured Image | 3.7.0 | Múltiples imágenes destacadas | Evaluar; puede reemplazarse por ACF/Elementor |
| Easy WP SMTP | 1.3.9.1 | Envío de correo | Reemplazar por WP Mail SMTP actual |
| WP ERP | 1.4.5 | ERP/CRM/HR | **Descartar** (datos casi vacíos) |
| Far Future Expiry Header | 1.4 | Cache headers | Descartar o mover a NGINX |
| Force Regenerate Thumbnails | 2.0.6 | Regenerar miniaturas | Solo herramienta; no instalar en B |
| LayerSlider | 6.1.0 | Sliders del home | **Reemplazar** por Elementor |
| Loco Translate | 2.3.0 | Traducciones | Evaluar; puede usarse en B |
| Maintenance | 3.6.1 | Modo mantenimiento | Descartar; usar plugin moderno si se necesita |
| Ninja Forms | 3.4.13 | Formulario de contacto | **Reemplazar** por Elementor Pro Form |
| Sucuri Scanner | 1.8.21 | Seguridad/auditoría | **Reemplazar** por Wordfence o Sucuri actual |
| User Role Editor | 4.51.1 | Roles | Evaluar; solo si se necesita |
| WooCommerce PPEC | 1.6.14 | PayPal Express (obsoleto) | **Reemplazar** por WooCommerce PayPal Payments |
| WooCommerce PDF Invoices | 2.2.14 | Facturas PDF | Mantener solo si la tienda continúa |
| WooCommerce | 3.6.4 | Tienda | **Actualizar** si la tienda continúa |
| WP Super Cache | 1.6.7 | Caché | Reemplazar según hosting |
| WP Sweep | 1.1.0 | Limpieza de BD | Herramienta puntual; no instalar |

## Presentes pero inactivos

| Plugin | Versión | Estado | Decisión |
|---|---:|---|---|
| Akismet | 4.1.2 | Inactivo | Evaluar si hay comentarios |
| EWWW Image Optimizer | — | **Carpeta incompleta** (solo `vendor/`) | Descartar |
| Hello Dolly | 1.7.2 | Inactivo | Descartar |
| Limit Login Attempts Reloaded | 2.25.3 | Inactivo, sin trackear | **Elegir uno solo** si se usa limitación de login |
| WPS Limit Login | 1.5.6 | Inactivo, sin trackear | **Elegir uno solo**; evitar duplicados |

## Ausentes con tablas huérfanas

| Plugin | Tablas | Acción |
|---|---|---|
| UkuuPeople CRM | `wp_ukuu_favorites` | No migrar; eliminar tablas en B |
| ZeroBS CRM | `wp_zbscrm_api_keys`, `wp_crm_log*` | No migrar |
| MasterSlider | `wp_masterslider_*` | No migrar |
| Nextend Smart Slider 3 | `wp_nextend2_*` | No migrar |

## Notas

- El array `active_plugins` tiene 19 entradas con un hueco en el índice 17; probablemente un plugin eliminado (¿EWWW?).
- Hay dos plugins de limitación de login conviviendo; en B debe quedar **solo uno** o ninguno (el hosting/WAF puede cubrirlo).
- No hay WPBakery ni Elementor en el legacy.
- Las versiones listadas son las que están en el respaldo; la producción podría diferir en plugins no verificables públicamente.

## Stack final de B

Ver la tabla al inicio de este documento y el manifiesto [`plugins-descargados.md`](plugins-descargados.md).

**Herramientas de desarrollo (no producción):**

- Query Monitor
- WP-CLI (incluido en la imagen)
- Mailpit (servicio)
- Adminer (servicio)
