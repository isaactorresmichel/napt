# V-09 — UI ES en español

**Fecha:** 2026-12-14 · **Alcance:** packs de idioma y traducciones del tema hijo · **Sin rebuild, sin tocar tema PHP, BD de contenido, compose, HTML, A ni B.**

## Resultado

| Área | Antes | Ahora |
|---|---|---|
| Core | Solo `en_US` | `en_US` + `es_ES` |
| WooCommerce | Sin pack ES | `woocommerce` `es_ES` instalado |
| Ninja Forms | Sin pack ES | `ninja-forms` `es_ES` instalado |
| Polylang Pro | Sin pack ES | `polylang-pro` `es_ES` instalado |
| Tema padre (GeneratePress) | Sin pack ES | `generatepress` `es_ES` instalado |
| Tema hijo | Sin `languages/` | `es_ES.po` + `es_ES.mo` (20 entradas) |

El locale de Polylang para ES es `es_ES`, así que los packs se instalaron con ese locale. `WPLANG` sigue en `en_CA`: las páginas EN no cambian.

## Cadenas verificadas

| Página | Evidencia |
|---|---|
| `/es/inicio/` | “Servicios” |
| `/es/contacto/` | “¡Gracias por contactarme!” · “Llama o envía un correo electrónico para obtener información adicional” |
| `/es/videos-es/` | “Entradas anteriores” · “Navegación de entradas” |
| `/es/carrito-de-compras/` | “Tu carrito está vacío” · “Finalizar compra” · “Subtotal” (con producto en sesión) |
| `/es/caja/` | “Detalles de facturación” · “Información adicional” · “Realizar el pedido” |
| `/es/mi-cuenta/` | “Acceder” · “Contraseña” · “Nombre de usuario o correo electrónico” · “Recuérdame” |
| `/es/blog-es/` | “Buscar” (buscador GeneratePress) · “Lo sentimos, no se encontraron resultados” |

Barrido de tokens en inglés en `/es/servicios/`, `/es/product/una-persona/`, carrito, caja y cuenta: sin coincidencias visibles (las apariciones de “Product/Description/Reviews” eran clases CSS, schema o comentarios JS).

**Regresión EN:** `/`, `/about-us/`, `/services/` siguen en inglés. `wp option get WPLANG` → `en_CA`.

## Cambios

- **Instalados (runtime):** `wp language core install es_ES`; `wp language plugin install {woocommerce,ninja-forms,polylang-pro} es_ES`; `wp language theme install generatepress es_ES`.
- **Tema hijo (versionado):** `web/app/themes/napt-child/languages/es_ES.po` y `.mo`, con cadenas del tema legacy `napt` (`lang/es_MX.po`, 2019) y frases oficiales del core es_ES para lo que A no traducía (`Older posts`, `Newer posts`, `Posts navigation`, `Pages:`).
- **Copias de respaldo (runtime):** `web/app/languages/napt-child-es_ES.mo` y `web/app/languages/themes/napt-child-es_ES.mo`.
- **No se editó** `functions.php` ni otro PHP: se comprobó que el MO del tema se carga con solo existir en `napt-child/languages/`.

## Comandos de verificación

```bash
wp language core list --status=installed
wp language plugin list --all --fields=plugin,language,status | grep es_ES
wp language theme list --all --fields=theme,language,status | grep es_ES
wp option get WPLANG
curl -s http://napt-progressive.localhost:8100/es/contacto/ | grep "¡Gracias por contactarme!"
curl -s http://napt-progressive.localhost:8100/es/carrito-de-compras/ | grep "Tu carrito está vacío"
```

## Deferred

| ID | Tema | Detalle |
|---|---|---|
| V09-D1 | Persistencia en rebuild | Los packs de idioma viven solo en `web/app/languages` del contenedor; se pierden al reconstruir. Developer 3 debe hornearlos en el build o provisionarlos en deploy. El tema hijo sí queda versionado. |
| V09-D2 | Packs no disponibles | `polylang-wc`, `LayerSlider` y `napt-core` no tienen `es_ES`; sin cadenas front en inglés detectadas. |
| V09-D3 | Título de formulario | El formulario de contacto conserva “Contact Me - Copy” (configuración Ninja Forms, no UI). Decisión de contenido. |
| V09-D4 | Tooltip del front-page | `title="Services"` fijo en PHP; el texto visible ya es “Servicios”. Requiere editar tema PHP (fuera de alcance). |
| V09-D5 | Sin traducción en A | Plural de comentarios y etiquetas de admin (Primary/Footer/Social Navigation): A tampoco las traducía. |
| V09-D6 | Permisos | `web/app/languages` quedó `root:root 755`; futuras actualizaciones `wp language` como `www-data` fallarán. |

## Estado

V-09 **cerrado en el alcance de UI** (packs + cadenas del tema), con V09-D1/D2/D6 pendientes de build. Sin PII, sin commit/push; A/B intactos.

**Nota de concurrencia:** durante la tarea otro hilo modificó `functions.php`, `header.php`, `footer.php` y añadió `templates/sidebar.php` en el tema hijo (ajeno a V-09). Esta tarea solo escribió `languages/` y los reportes de `content/qa/`. `functions.php` sigue sin `load_child_theme_textdomain`; el MO del tema se carga igualmente desde `napt-child/languages/` (verificado).
