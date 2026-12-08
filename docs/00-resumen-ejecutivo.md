# 00 — Resumen ejecutivo

**Fecha de auditoría:** 2026-12-08
**Sitio:** nutritionandpersonaltraining.com
**Alcance:** respaldo completo (código + base de datos + uploads), configuración Docker, y verificación de producción.

---

## Qué se recibió

Un respaldo con dos capas de distinta antigüedad:

| Capa | Fecha | Estado |
|---|---|---|
| Código WordPress, tema, plugins, Docker | 2019 (último commit 2019-06-16) | Congelado en `napt-legacy/` |
| Base de datos | 2026-12-08 09:46 | Dump de 3.0 MB, 93 tablas |
| Uploads | 2017–2026 (solo medios de 2017) | 299 archivos, 41 MB totales |

La producción sigue en línea y coincide con el respaldo en los assets públicos verificables (hash SHA-256 de `main.css` idéntico).

---

## Números clave

- **WordPress 5.2.1** (EOL junio 2019) sobre **PHP 7.2.34** (EOL noviembre 2020).
- **93 tablas**, 522 opciones, 323 posts, 5,064 postmeta, 437 usermeta.
- **14 usuarios**: 3 de staff y 11 clientes.
- **21 páginas** publicadas (11 EN / 10 ES), **2 posts**, **9 videos**, **33 productos**.
- **72 pedidos** históricos por **$5,136.20 USD** (2017–2026).
- **29 adjuntos**, todos presentes localmente; **299 archivos** en uploads.
- **Polylang** EN/ES con `hide_default` y slugs traducidos.
- **Sin rastros de WPBakery** (`[vc_*` y `js_composer` = 0). El contenido es HTML de Gutenberg + LayerSlider/MasterSlider.

---

## Hallazgos críticos

1. **Backdoor de reseteo de contraseña en producción**
   `https://nutritionandpersonaltraining.com/dev/password_reset.php` responde 404 pero sirve el formulario y ejecuta el POST. Solo valida que el usuario exista; no pide token ni autenticación. Permite tomar cuentas de `carla`, `isaac` o `contacto`. **Confirmado con un usuario inexistente, sin alterar cuentas reales.**
2. **`phpinfo()` expuesto** en `/info.php` y `/dev/index.php`.
3. **Stack sin soporte**: WP 5.2.1, PHP 7.2.34, WooCommerce 3.6.4, Polylang 2.5.4, WP ERP 1.4.5.
4. **Credenciales live de PayPal** y secreto OAuth de Ninja Forms dentro del dump, además de hashes y PII.
5. **`www` sin certificado TLS válido.**

El detalle y las acciones están en [`04-seguridad-hallazgos.md`](04-seguridad-hallazgos.md).

---

## Decisiones tomadas

| Decisión | Estado |
|---|---|
| Directorio A = `napt-legacy` (congelado) | ✅ Hecho |
| Directorio B = `napt-next` (nuevo Bedrock) | ⏳ Pendiente |
| Workspace raíz = `napt-workspace` | ✅ Hecho |
| Documentación y backlog en el workspace | ✅ Hecho |
| Migración a Elementor Free | ✅ Confirmada por el cliente |
| Reconstrucción manual de páginas (no hay WPBakery que convertir) | ✅ Confirmado técnicamente |
| WooCommerce, WP ERP, Polylang y plugins definitivos | ⏸ Pendiente de decisión |

---

## Estado de los entornos

- **A (`napt-legacy`)**: archivos movidos, dump ordenado con hash, repo git congelado en rama `legacy/frozen` y tag `legacy-snapshot-2026-12-08`. Docker aún no se levanta; el plan está en [`07-entorno-a-legacy.md`](07-entorno-a-legacy.md).
- **B (`napt-next`)**: no creado. Se espera cerrar la decisión de plugins para definir el stack exacto y el `composer.json`. Plan en [`08-entorno-b-next.md`](08-entorno-b-next.md).

---

## Siguiente paso recomendado

1. Cerrar la matriz de plugins (ver [`anexos/matriz-plugins.md`](anexos/matriz-plugins.md)).
2. Ejecutar T-004: levantar A e importar el dump para validar la restauración.
3. Crear B con el stack acordado y una página piloto Elementor EN/ES.
4. En paralelo, atender la seguridad de producción (backdoor, `phpinfo`, rotación de PayPal).
