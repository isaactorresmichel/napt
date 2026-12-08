# 06 — Plan de migración a Elementor

## Principio

La migración es **reconstrucción asistida**, no conversión automática:

- No hay shortcodes de WPBakery en la BD.
- El contenido está en HTML de Gutenberg/HTML clásico.
- Los sliders son LayerSlider/MasterSlider, que no se migran.
- Elementor Free no puede importar HTML y convertirlo en widgets; se reconstruye con widgets nativos.

La estrategia es extraer el copy y los medios del legacy, reconstruir cada página en Elementor con un sistema de diseño común, y validar contra el sitio viejo.

---

## Limitaciones de Elementor Free y mitigaciones

| Necesidad | Elementor Free | Mitigación |
|---|---|---|
| Header/footer | ❌ Theme Builder es Pro | Tema hijo de Hello Elementor con header/footer PHP/CSS, o plugin gratuito “Elementor Header & Footer Builder” |
| Formularios | ❌ Form widget es Pro | Fluent Forms Free (recomendado) o Contact Form 7 / WPForms Lite |
| WooCommerce | ❌ Builder es Pro | Plantillas por defecto de WooCommerce + CSS del tema hijo |
| Popups | ❌ | No se usan; si se necesitan, plugin gratuito específico |
| CSS por widget | ❌ | CSS global en el tema hijo |
| Contenido dinámico | ❌ | El sitio es estático; se escribe en cada página |
| Slides | ❌ | Image Carousel de Elementor Free o carrusel propio |
| Traducir plantillas | ❌ (requiere Pro) | No se usa Theme Builder; se traducen páginas con Polylang + connector |

**Decisión:** aceptar Elementor Free con estas mitigaciones. Ver ADR-002.

---

## Sistema de diseño (B)

Antes de migrar páginas, definir en Elementor Site Settings:

- **Colores globales:** primario (rojo `#de3e3e` del legacy), texto, fondo, grises, enlaces.
- **Tipografías:** una sans para texto y una display para títulos (las del legacy son Helvetica/Arial; se puede mantener o mejorar).
- **Escala tipográfica:** H1–H6, párrafo, botones.
- **Espaciados:** contenedores de 1200 px, padding consistente.
- **Botones:** primario/secundario, tamaños y estados.
- **Header/footer:** construidos en el tema hijo (o Header & Footer Builder).
- **Componentes reutilizables:** hero, tarjetas de servicio, CTA, testimonial, lista de precios.

---

## Inventario y olas de migración

### Ola 0 — Base

1. Crear B limpio (T-006) e instalar WordPress + Elementor (T-007).
2. Instalar Elementor Free, Hello Elementor, tema hijo, Polylang + connector, Fluent Forms.
3. Configurar kit de diseño y header/footer.
4. Crear páginas esqueleto EN/ES.

### Ola 1 — Piloto

- **Home EN** (`/`) y **Home ES** (`/es/`).
- Reconstruir hero, servicios, sliders (como carrusel), CTA y footer.
- Validar con la clienta: diseño, copy, tono, imágenes.
- Medir performance y ajustar el sistema de diseño.

### Ola 2 — Páginas corporativas

| EN | ES |
|---|---|
| `/about-us/` | `/es/nosotros/` |
| `/services/` | `/es/servicios/` |
| `/contact/` | `/es/contacto/` |
| `/videos/` | `/es/videos-es/` |
| `/terms-and-conditions/` | `/es/terminos-y-condiciones/` |
| `/blog/` | `/es/blog-es/` |

### Ola 3 — Tienda

- Productos EN/ES (33).
- Shop, cart, checkout, my account.
- Configurar WooCommerce y PayPal (sandbox primero).
- Si la tienda no continúa, archivar productos y redirigir `/shop/` a servicios.

### Ola 4 — Cierre

- Redirects 301.
- SEO: títulos, metas, sitemap, robots, Search Console.
- QA final y performance.

---

## Extracción de contenido

Para no reescribir:

1. Exportar de la BD los `post_content` de las 21 páginas y 2 posts.
2. Convertir HTML a Markdown o HTML limpio (sin shortcodes ni estilos inline).
3. Inventariar imágenes usadas por página (postmeta, sliders, contenido).
4. Preparar un documento por página con: título, copy, imágenes, CTAs, metadatos SEO.
5. Reconstruir en Elementor usando ese documento como fuente.

Se puede usar WP-CLI en A para exportar:

```bash
wp post list --post_type=page --fields=ID,post_title,post_name --format=table
wp post get 15 --field=post_content > home-en.html
```

---

## Medios

- Copiar solo las imágenes usadas (29 adjuntos + imágenes de sliders).
- Optimizar a WebP/AVIF y tamaños responsive.
- Mantener `alt`, `title` y `caption` cuando existan.
- Renombrar archivos con nombres descriptivos (los actuales tienen nombres como `IMG_0049-compressed.jpg`).
- No copiar `uploads/sucuri`, `wc-logs`, `wpo_wcpdf`, GeoIP ni cachés.

---

## Formularios

- Recrear el formulario de contacto con Fluent Forms.
- Campos: nombre, email, teléfono (opcional), mensaje, consentimiento.
- Configurar SMTP (WP Mail SMTP o Easy WP SMTP) y Mailpit en local.
- No importar los 91 envíos históricos a B; se conservan en A como archivo.
- Definir antispam (honeypot/recaptcha) sin depender de Elementor Pro.

---

## Multilenguaje

- Polylang Free con EN por defecto oculto y ES en `/es/`.
- Connect Polylang for Elementor (gratuito) para traducir páginas de Elementor.
- Menús y widgets por idioma.
- Slugs traducidos: mantener los del legacy para minimizar redirects (ver [`09-mapa-urls-y-redirects.md`](09-mapa-urls-y-redirects.md)).
- El switcher de idioma se implementa con el widget del connector o un shortcode en el header.

---

## SEO y redirects

- Mantener slugs actuales cuando sea posible.
- Redirigir `/app/*` y `/content/*` si cambia la estructura de B (en Bedrock el core no se expone).
- Redirigir productos descontinuados a `/services/` o `/shop/`.
- Generar `sitemap.xml`, `robots.txt` y verificar en Search Console.
- Conservar títulos y descripciones; mejorar los que sean genéricos.

---

## QA por página

- [ ] Copy completo y aprobado.
- [ ] Imágenes con alt y sin enlaces roscos.
- [ ] Responsive (móvil, tablet, desktop).
- [ ] Enlaces internos y externos.
- [ ] Formularios envían y llegan a Mailpit/SMTP.
- [ ] Idioma EN/ES y switcher.
- [ ] Metadatos SEO.
- [ ] Performance (LCP, CLS, peso de página).
- [ ] Accesibilidad básica (contraste, foco, navegación con teclado).

---

## Estimación de esfuerzo (referencia)

| Ola | Páginas | Esfuerzo aproximado |
|---|---:|---:|
| 0 — Base | — | 1–2 días |
| 1 — Piloto Home | 2 | 2–3 días |
| 2 — Corporativas | 12 | 4–6 días |
| 3 — Tienda | 33 productos + 8 páginas | 4–7 días |
| 4 — SEO/QA/redirects | — | 2–3 días |

Son estimaciones de desarrollo; no incluyen tiempos de aprobación del cliente ni creación de contenido nuevo.
