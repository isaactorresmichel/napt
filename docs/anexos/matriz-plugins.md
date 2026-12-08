# Matriz de plugins del legacy

## Activos (19 en `active_plugins`)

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
| Ninja Forms | 3.4.13 | Formulario de contacto | **Reemplazar** por Fluent Forms |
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

## Propuesta para B (mínimo)

**Siempre:**

- Elementor Free
- Hello Elementor + tema hijo
- Polylang + Connect Polylang for Elementor
- Fluent Forms
- WP Mail SMTP (o Easy WP SMTP actualizado)
- Rank Math o Yoast (fase SEO)
- Un solo plugin de seguridad (fase staging/producción)

**Si la tienda continúa:**

- WooCommerce
- WooCommerce PayPal Payments
- WooCommerce PDF Invoices (si aplica)

**Herramientas de desarrollo (no producción):**

- Query Monitor
- WP-CLI
- Mailpit (servicio, no plugin)
