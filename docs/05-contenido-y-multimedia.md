# 05 — Contenido y multimedia

## Formato del contenido

- **No hay WPBakery** en la base de datos: `[vc_*` = 0 y `js_composer` = 0.
- Las páginas están guardadas como **HTML de Gutenberg** (`<!-- wp:html -->`) y HTML clásico.
- Los sliders son **LayerSlider 6.1.0** (2 sliders) y **MasterSlider** (1 slider, plugin ausente).
- No hay Elementor instalado (`elementor` = 0 referencias).

**Consecuencia:** la migración a Elementor será **reconstrucción asistida** usando el HTML/texto como fuente, no una conversión automática de shortcodes.

---

## Decisiones de migración de contenido

| Contenido | Decisión |
|---|---|
| Páginas EN/ES | Migrar todas, con diseño **1:1** |
| Posts | Conservar los 2 posts |
| Videos (CPT) | Conservar el CPT y sus plantillas |
| Productos | **Migrar los 33**, mismos precios y textos; actualizaciones posteriores |
| Pedidos | **Archivar**; no migrar |
| Clientes | **Archivar**; no migrar |
| Formularios | Recrear con **Elementor Pro Form**; labels ES corregidos |
| Sliders | **Conservar LayerSlider 9.0.2**; importar los 2 sliders |
| Comentarios | No migrar |
| Medios | Copiar solo los usados, optimizados |
| Slugs | Mantener los actuales para no romper SEO |

---

## Páginas EN/ES

> **Slugs vs. rutas completas:** en las filas `page`, la columna muestra la
> **ruta completa** (`/about-us/`, `/es/nosotros/`). En las filas `product`,
> muestra **solo el slug**: WooCommerce lo publica bajo `/product/<slug>/` y
> `/es/product/<slug>/`. Los slugs no cambian; la base `/product/` se aplica al
> construir B. Ejemplo: `una-persona` → `/es/product/una-persona/`
> (`/es/una-persona/` da `404`).

| ID EN | Tipo | Título EN | URL EN | ID ES | URL ES |
|---:|---|---|---|---:|---|
| 15 | page | Home | `/` | 453 | `/es/inicio/` |
| 18 | page | Blog | `/blog/` | 470 | `/es/blog-es/` |
| 28 | page | About us | `/about-us/` | 460 | `/es/nosotros/` |
| 30 | page | Services | `/services/` | 475 | `/es/servicios/` |
| 34 | page | Videos | `/videos/` | 468 | `/es/videos-es/` |
| 36 | page | Contact | `/contact/` | 466 | `/es/contacto/` |
| 126 | page | Shop | `/shop/` | 480 | — (borrador, sin slug) |
| 127 | page | Cart | `/cart/` | 477 | `/es/carrito-de-compras/` |
| 128 | page | Checkout | `/checkout/` | 478 | `/es/caja/` |
| 129 | page | My account | `/my-account/` | 479 | `/es/mi-cuenta/` |
| 132 | page | Terms and conditions | `/terms-and-conditions/` | 473 | `/es/terminos-y-condiciones/` |
| 131 | product | One on One — 10 sessions | `/personal-training-one-on-one-10-sessions/` | 486 | `/es/una-persona/` |
| 134 | product | Group (max 2) — 10 sessions | `/personal-training-group-2-people-10-sessions/` | 487 | `/es/grupo-max-2-personas-10-sesiones/` |
| 135 | product | Group (max 2) — single session | `/personal-training-group-2-people-single-session/` | 488 | `/es/grupo-max-2-personas-sesion-unica/` |
| 137 | product | One on One — 1 session | `/personal-training-one-on-one-1-session/` | 489 | `/es/una-persona-1-sesion/` |
| 138 | product | In person — 1 race | `/running-inperson-1-race/` | 491 | `/es/en-persona-1-carrera/` |
| 139 | product | Online training — 6 weeks | `/personal-training-online-training-6-weeks/` | 490 | `/es/en-linea-6-semanas/` |
| 140 | product | Online — 1 race | `/online-1-race/` | 492 | `/es/enlinea-1-carrera/` |
| 142 | product | Basic nutrition coaching | `/basic-nutrition-coaching/` | 497 | `/es/consulta-basica-de-nutricion/` |
| 143 | product | Sports nutrition coaching | `/sports-nutrition-coaching/` | 498 | `/es/nutricion-deportiva/` |
| 177 | product | Online 8-week program | `/online-training-8-weeks/` | 495 | `/es/programa-enlinea-8-semanas/` |
| 248 | product | Monthly fee — more than 1 race | `/monthly-fee-for-more-than-1-race-program-all-online/` | 496 | `/es/programa-mensual-running/` |
| 249 | product | Monthly packages (3/6 months) | `/montly-packages-available-in-3-and-6-months-please-contact-me-first-for-availability/` | 499 | `/es/paquetes-mensuales-disponibles-en-3-y-6-meses/` |
| 250 | product | Simple consultation | `/simple-training-or-nutrition-consultation/` | 506 | `/es/consulta-simple-de-nutricion-sin-plan-alimenticio/` |
| 251 | product | Nutrition + training bundles | `/nutrition-personal-training-bundles/` | 503 | `/es/paquetes-de-nutricion-y-entrenamiento-personal/` |
| 254 | product | Corporate training | `/corporate-training/` | 502 | `/es/educacion-a-grupos-corporativo/` |
| 255 | product | Race nutrition support | `/race-nutrition-support/` | 501 | `/es/apoyo-nutricional-durante-la-competencia/` |

> **Home ES:** la URL canónica es **`/es/inicio/`** (ID 453). `/es/` responde
> `301` a `/es/inicio/` en A (mismo host) y debe conservarse ese alias como
> redirect en B. El baseline visual y las comparaciones usan siempre
> `/es/inicio/`, nunca la URL del alias. Ver `docs/09-mapa-urls-y-redirects.md`.
>
> La página ES de Shop (ID 480) existe pero está en **borrador** (`draft`) y con
> `post_name` vacío: no tiene URL publicada. `/es/tienda/` es **404** en A; ese
> slug es el **objetivo de B**, no una URL heredada. Se define al publicar la
> página en Polylang/WooCommerce.

---

## Posts

| ID | Slug | Título |
|---:|---|---|
| 1 | `online-training` | Online training |
| 95 | `training-hills-can-be-fun` | Training hills can be fun |

Solo hay 2 artículos de blog; el sitio es principalmente corporativo/tienda.

---

## Videos (CPT `videos`)

9 entradas publicadas. Se listan en la página `/videos/` y `/es/videos-es/`. El CPT está registrado por el tema/código propio, no por un plugin estándar. En B hay que decidir si se recrea como CPT o se usa una galería de Elementor.

---

## Productos

- 33 productos publicados (17 EN / 16 ES).
- 18 con precio y stock; 15 son servicios por cotización (`outofstock`).
- Categorías: Personal Training, Running Coaching, Nutrition Coaching, Other Services.
- 40 filas en `wp_wc_product_meta_lookup` (incluye variaciones/duplicados).
- Sin cupones activos relevantes.

---

## Menús y widgets

- **5 menús** (`nav_menu`): Main menu EN, Menú principal ES, Social Networks, Contact, Footer.
- **Polylang** asigna menús por idioma al tema `napt`.
- Widgets: menús, categorías de producto, carrito, búsqueda, posts recientes, comentarios.
- Sidebars del tema: `sidebar-primary`, `sidebar-footer`, `contact-region`.

---

## Formularios

- **Ninja Forms 3.4.13** con 2 formularios y **91 envíos**.
- Los envíos son datos de contacto (PII). No se migran a B; se archivan en el dump.
- En B se recrean con **Elementor Pro Form**.
- Campos legacy (verificados en A el 2026-12-08):
  - EN: **Name / Email / Message / Submit**; placeholders `name`, `email`, `message`.
  - ES: placeholders `Nombre`, `E-mail`, `Mensaje`, botón **Enviar**.
- **Sin labels visibles:** en A los formularios muestran solo placeholders; no hay
  etiquetas a la vista sobre los campos. El 1:1 exige mantener esa apariencia.
- **Decisión:** conservar los placeholders indicados (`name`, `email`, `message`
  en EN; `Nombre`, `E-mail`, `Mensaje` en ES) y añadir en B **labels accesibles
  visualmente ocultos** (asociación `for`/`id` o `aria-label`) para no alterar el
  diseño ni perder accesibilidad. No se muestran labels a la vista.
- Los 91 envíos históricos no se importan.

---

## Sliders

| Plugin | Sliders | Decisión |
|---|---:|---|
| LayerSlider 6.1.0 | 2 (EN y ES) | **Conservar**; migrar a LayerSlider 9.0.2 |
| MasterSlider | 1 | No migrar (plugin ausente) |
| Nextend Smart Slider 3 | 1 slider / 4 slides | No migrar (plugin ausente) |

Los sliders usan imágenes de 2017 alojadas en `/content/uploads/2017/02/` y `/2017/04/`. Para el 1:1 se importan a LayerSlider 9.0.2; si el formato no es compatible, se reconstruyen con las mismas imágenes, textos y animaciones.

**Hallazgo QA (2026-12-08):** el slider de la **home ES** no se renderiza con
LayerSlider sino con **Swiper** (autoplay + loop). A sigue siendo la fuente de
verdad de contenido, estilos y responsive, pero su **orden de slides no es
fijo**: `orderby=rand` hace que cada carga devuelva “Entrenamiento personal” y
“Coaching de running” en orden distinto, así que la captura de A es solo una
muestra de ese orden.

Por eso B adopta una **excepción de orden estable aprobada**: “Entrenamiento
personal” → “Coaching de running” en todos los viewports, con “Entrenamiento
personal” como slide inicial/activo. No se reproduce la aleatoriedad.

Referencias:
- Regla y procedimiento de verificación:
  [`12-paridad-visual-1a1.md` → “Verificación del carrusel ES”](12-paridad-visual-1a1.md#verificación-del-carrusel-es).
- Evidencia del QA A vs producción (causa `orderby=rand`, resultados por
  viewport y excepción aprobada):
  [`qa/qa-a-vs-produccion-2026-12-08.md`](qa/qa-a-vs-produccion-2026-12-08.md).

---

## Multimedia

| Métrica | Valor |
|---|---:|
| Archivos en `uploads` | 299 |
| Tamaño total | 41 MB |
| Medios reales (2017) | 18 MB |
| Adjuntos en BD | 29 |
| Adjuntos presentes localmente | 29 (100%) |
| Carpetas 2019–2026 | vacías (0 B) |

### Estructura

```text
uploads/
├── 2017/                 # 18 MB, único año con medios
├── 2019..2026/           # carpetas vacías
├── GeoIP.dat, GeoIPv6.dat, GeoLite2-Country.mmdb
├── master-slider/
├── resized/
├── sucuri/               # logs/auditoría (no migrar)
├── wc-logs/              # logs de WooCommerce (no migrar)
├── woocommerce_uploads/
├── woocommerce-placeholder.png
└── wpo_wcpdf/            # PDFs y fuentes (no migrar)
```

- Las imágenes se referencian con el dominio de producción (`https://nutritionandpersonaltraining.com/content/uploads/...`).
- Las rutas absolutas `/var/www/...` aparecen solo en `wp_ewwwio_images` (caché del optimizador), no en contenido.
- No faltan adjuntos.

---

## Contenido y PII

- `wp_nf3_*`: 91 envíos con nombre, email y mensaje.
- `wp_comments`: 135 comentarios, en su mayoría notas de WooCommerce y de `usuario_02`; 2 pendientes.
- `wp_woocommerce_order_itemmeta` y `wp_postmeta`: direcciones, teléfonos, emails, IPs y user agents.
- `wp_woocommerce_sessions`: 967 filas con datos de sesión.

**Regla:** el contenido editorial se puede reutilizar; los datos de clientes no se migran a B sin sanitizar.
